<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Vite;

$dir = getenv('IMP07_DIR');
if (! $dir || getenv('APP_ENV') !== 'testing' || getenv('DB_DATABASE') !== $dir.'/qa.sqlite'
    || ! is_file($dir.'/qa.sqlite') || getenv('DB_CONNECTION') !== 'sqlite' || (string) getenv('DB_URL') !== '') {
    exit(1);
}
if (PHP_SAPI !== 'cli' && ! hash_equals(getenv('IMP07_TOKEN'), $_SERVER['HTTP_X_IMP07'] ?? '')) {
    http_response_code(403);
    exit;
}
chdir(dirname(__DIR__, 2));
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->addAbsoluteCachePathPrefix(substr($dir, 0, 2));
$app->useEnvironmentPath($dir)->useStoragePath($dir.'/storage');
if (PHP_SAPI !== 'cli') {
    $app->instance('request', Request::capture());
}
$kernel = $app->make(PHP_SAPI === 'cli' ? Kernel::class : Illuminate\Contracts\Http\Kernel::class);
try {
    $kernel->bootstrap();
} catch (Throwable $e) {
    exit(4);
}
Http::preventStrayRequests();
if (! $app->environment('testing') || storage_path() !== $dir.'/storage'
    || config('database.default') !== 'sqlite' || config('database.connections.sqlite.url')
    || config('database.connections.sqlite.database') !== $dir.'/qa.sqlite') {
    exit(2);
}
if (PHP_SAPI === 'cli') {
    if (filesize($dir.'/qa.sqlite') || $kernel->call('migrate', ['--force' => true])) {
        exit(3);
    }
    foreach (['user', 'management', 'superadmin'] as $role) {
        User::factory()->create([
            'username' => $role === 'superadmin' ? 'iRzell' : 'qa-'.$role,
            'role' => $role, 'password' => getenv('IMP07_TOKEN'),
        ]);
    }
    ActivityLog::create([
        'actor_user_id' => 1, 'actor_role' => 'user',
        'actor_snapshot' => ['id' => 1, 'username' => 'qa-user'],
        'module' => 'qa', 'action' => 'inspect', 'summary' => 'QA drawer',
        'subject_type' => User::class, 'subject_id' => 1, 'changes' => [],
    ]);
    exit;
}
if ($_SERVER['REQUEST_URI'] === '/__probe') {
    exit('isolated');
}
Vite::useBuildDirectory('build')->useHotFile($dir.'/hot');
$app->handleRequest(Request::capture());
