import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { lstatSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const [action, directory = 'public/lx-build'] = process.argv.slice(2);
assert(['stamp', 'verify'].includes(action), 'Usage: hostinger-assets.mjs stamp|verify [directory]');

const sha256 = (bytes) => createHash('sha256').update(bytes).digest('hex');
const json = (file) => JSON.parse(readFileSync(join(directory, file), 'utf8'));
const git = (...args) => execFileSync('git', args);

// Git object IDs are stable when an asset-only commit is added or a PR is merged.
const sourceEntries = git('ls-tree', '-rz', 'HEAD', '--',
    'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes',
    '.env.example', 'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json',
    'tsconfig.json', 'vite.config.ts', 'scripts/hostinger-assets.mjs', '.github/workflows/tests.yml',
).toString().split('\0');
const sourceChecksum = sha256(sourceEntries
    .filter((entry) => !entry.split('\t', 2)[1]?.startsWith('public/lx-build/'))
    .join('\0'));

assert(lstatSync(directory).isDirectory(), 'Release must be a directory');
assert(lstatSync(join(directory, 'assets')).isDirectory(), 'Assets must be a directory');
const rootFiles = readdirSync(directory).filter((file) => !['release.json', 'assets'].includes(file));
assert.deepEqual(rootFiles.sort(), ['fonts-manifest.json', 'manifest.json'], 'Unexpected release files');

const files = {};
const assets = readdirSync(join(directory, 'assets')).sort();

for (const asset of assets) {
    assert(/^[\w.-]+\.(js|css|woff2?|svg|png|webp|avif|jpe?g|gif)$/.test(asset), `Unexpected asset: ${asset}`);
}

for (const file of [...rootFiles, ...assets.map((asset) => `assets/${asset}`)]) {
    assert(lstatSync(join(directory, file)).isFile(), `Invalid release file: ${file}`);
    files[file] = sha256(readFileSync(join(directory, file)));
}

function verifyAsset(file) {
    assert(typeof file === 'string' && file.startsWith('assets/') && Object.hasOwn(files, file), `Missing asset: ${file}`);
}

const manifest = json('manifest.json');

for (const entry of ['resources/js/app.ts', 'resources/css/app.css']) {
    assert(manifest[entry]?.isEntry, `Missing manifest entry: ${entry}`);
}

for (const chunk of Object.values(manifest)) {
    for (const file of [chunk.file, ...(chunk.css ?? []), ...(chunk.assets ?? [])]) {
        verifyAsset(file);
    }

    for (const entry of [...(chunk.imports ?? []), ...(chunk.dynamicImports ?? [])]) {
        assert(Object.hasOwn(manifest, entry), `Missing manifest dependency: ${entry}`);
    }
}

const fonts = json('fonts-manifest.json');
verifyAsset(fonts.style.file);

for (const preload of fonts.preloads) {
    verifyAsset(preload.file);
}

for (const family of Object.values(fonts.families)) {
    for (const variant of Object.values(family.variants)) {
        for (const { file } of variant.files) {
            verifyAsset(file);
        }
    }
}

const marker = join(directory, 'release.json');

if (action === 'stamp') {
    const revision = git('rev-parse', 'HEAD').toString().trim();
    writeFileSync(marker, JSON.stringify({ revision, sourceChecksum, files }, null, 2) + '\n');
} else {
    assert(lstatSync(marker).isFile(), 'Release marker must be a regular file');
    const release = json('release.json');

    assert.match(release.revision, /^[0-9a-f]{40}$/);
    git('merge-base', '--is-ancestor', release.revision, 'HEAD');
    assert.equal(release.sourceChecksum, sourceChecksum, 'Frontend release was built for a different source tree');
    assert.deepEqual(release.files, files, 'Frontend release files fail checksum verification');
    console.log(`Verified Hostinger frontend from ${release.revision}`);
}
