"""Prepare a NEW, offline public-only LX release directory. Never deploys or switches a live root."""
from pathlib import Path, PurePosixPath
import argparse
import hashlib
import io
import json
import re
import subprocess
import tarfile


ENTRYPOINT = """<?php

use Illuminate\\Http\\Request;

define('LARAVEL_START', microtime(true));

// The application is deliberately outside the physical public document root.
$applicationRoot = realpath(dirname(__DIR__).'/lx-app-current');
if ($applicationRoot === false || $applicationRoot === __DIR__
    || str_starts_with($applicationRoot, __DIR__.DIRECTORY_SEPARATOR)
    || ! is_file($applicationRoot.'/vendor/autoload.php')
    || ! is_file($applicationRoot.'/bootstrap/app.php')) {
    http_response_code(503);
    exit('Service temporarily unavailable.');
}

if (file_exists($maintenance = $applicationRoot.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $applicationRoot.'/vendor/autoload.php';
$app = require_once $applicationRoot.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
"""


def sha256(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--repository', type=Path, default=Path.cwd())
    parser.add_argument('--revision', required=True)
    parser.add_argument('--output', type=Path, required=True)
    args = parser.parse_args()
    repo = args.repository.resolve(strict=True)
    out = args.output.resolve()
    receipt = out.parent / (out.name + '.receipt.json')
    if out.exists() or receipt.exists() or out.name in {'public_html', 'public', 'www'}:
        parser.error('Use a new, non-live candidate output directory.')
    if out == repo or repo in out.parents or out in repo.parents:
        parser.error('The output must be separate from the repository.')
    if not re.fullmatch(r'[0-9a-f]{40}', args.revision):
        parser.error('An exact 40-character commit is required.')

    def git(*command: str) -> bytes:
        return subprocess.check_output(['git', '-C', str(repo), *command])

    if git('rev-parse', 'HEAD').decode().strip() != args.revision:
        raise RuntimeError('Checkout does not match requested commit.')
    subprocess.run(['git', '-C', str(repo), 'diff', '--quiet', 'HEAD'], check=True)
    subprocess.run(['node', 'scripts/hostinger-assets.mjs', 'verify'], cwd=repo, check=True)
    archive = git('archive', '--format=tar', args.revision, 'public')
    payload: dict[str, bytes] = {}
    with tarfile.open(fileobj=io.BytesIO(archive), mode='r:') as tar:
        for member in tar.getmembers():
            path = PurePosixPath(member.name)
            if not path.parts or path.parts[0] != 'public' or path.is_absolute() or '..' in path.parts or chr(92) in member.name or ':' in member.name:
                raise RuntimeError('Unexpected archive path.')
            if member.isdir():
                continue
            if not member.isfile() or len(path.parts) < 2:
                raise RuntimeError('Only regular public files may be packaged.')
            rel = PurePosixPath(*path.parts[1:])
            if any(part.startswith('.') for part in rel.parts) and rel.as_posix() != '.htaccess':
                raise RuntimeError(f'Unexpected hidden public file: {rel}')
            if rel.parts[0] in {'hot', 'storage', 'build'} or rel.suffix.lower() in {'.map', '.sql', '.env'} or (rel.suffix.lower() == '.php' and rel.as_posix() != 'index.php'):
                raise RuntimeError(f'Unexpected development or private file: {rel}')
            stream = tar.extractfile(member)
            if stream is None:
                raise RuntimeError('Missing public file bytes.')
            if rel.as_posix() in payload:
                raise RuntimeError('Duplicate archive file.')
            payload[rel.as_posix()] = stream.read()

    for required in ('index.php', '.htaccess', 'robots.txt', 'ai-policy.txt', 'lx-build/release.json'):
        if required not in payload:
            raise RuntimeError(f'Missing required public file: {required}')
    marker = json.loads(payload['lx-build/release.json'])
    hashes = {path.removeprefix('lx-build/'): sha256(data) for path, data in payload.items() if path.startswith('lx-build/') and path != 'lx-build/release.json'}
    if hashes != marker['files']:
        raise RuntimeError('Archive asset hash map differs from release marker.')
    subprocess.run(['git', '-C', str(repo), 'merge-base', '--is-ancestor', marker['revision'], args.revision], check=True)

    # Generate the one reviewed entrypoint for a fixed-root shared-host layout.
    # Everything else is copied from tracked public/ files, not the working tree.
    payload['index.php'] = ENTRYPOINT.encode()
    out.mkdir(parents=True, exist_ok=False)
    for rel, data in payload.items():
        target = out.joinpath(*PurePosixPath(rel).parts)
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_bytes(data)
    receipt.write_text(json.dumps({
        'source_commit': args.revision,
        'asset_revision': marker['revision'],
        'public_files': len(payload),
        'asset_files': len(hashes),
        'index_sha256': sha256(payload['index.php']),
        'layout': 'sibling lx-app-current, public-only document root',
        'status': 'PREPARED_ONLY_NOT_DEPLOYED'
    }, indent=2) + chr(10), encoding='utf-8')
    print(f'Prepared {len(payload)} public files; verified {len(hashes)} compiled assets. No live changes.')


if __name__ == '__main__':
    main()
