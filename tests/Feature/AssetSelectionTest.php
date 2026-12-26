<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Vite;

it('keeps development assets independent of a stale release marker', function (string $environment, bool $release) {
    $original = app()->publicPath();
    $root = sys_get_temp_dir().'/lx-assets-'.bin2hex(random_bytes(6));
    mkdir($root.'/lx-build', 0700, true);
    touch($root.'/lx-build/release.json');
    app()->usePublicPath($root);
    app()->instance('env', $environment === 'ci-local' ? 'local' : $environment);
    Vite::useBuildDirectory('build')->useHotFile($root.'/hot');
    try {
        if ($environment === 'ci-local') {
            file_put_contents($root.'/lx-build/manifest.json', '{}');
        }
        (new AppServiceProvider(app()))->boot();
        expect(Vite::hotFile())->toBe($release ? public_path('lx-build/.hot') : $root.'/hot');
        mkdir($root.'/build');
        foreach (['build', 'lx-build'] as $directory) {
            file_put_contents($root.'/'.$directory.'/manifest.json', json_encode(['resources/js/app.ts' => ['file' => 'assets/app.js', 'isEntry' => true]]));
        }
        $script = Vite::asset('resources/js/app.ts');
        expect(parse_url($script, PHP_URL_PATH))->toEndWith($release ? '/lx-build/assets/app.js' : '/build/assets/app.js');
    } finally {
        app()->instance('env', 'testing');
        app()->usePublicPath($original);
        foreach (glob($root.'/*/manifest.json') as $manifest) {
            unlink($manifest);
        }
        if (is_dir($root.'/build')) {
            rmdir($root.'/build');
        }
        unlink($root.'/lx-build/release.json');
        rmdir($root.'/lx-build');
        rmdir($root);
    }
})->with([['local', false], ['testing', false], ['production', true], ['ci-local', true]]);
