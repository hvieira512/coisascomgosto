<?php

use Illuminate\Support\Facades\Process;

/*
 * Production starts with `php artisan optimize`, which caches the routes, and a
 * cached route file is never run. Bindings declared in routes/api.php once
 * vanished there: the product type endpoint answered 500 in production only.
 * Booted in a subprocess, against a route cache of its own.
 */
it('keeps the custom route bindings when the routes are cached', function () {
    $cache = storage_path('framework/testing/routes-'.getmypid().'.php');
    $env = ['APP_ROUTES_CACHE' => $cache, 'MYSQL_DATABASE' => config('database.connections.mysql.database')];

    try {
        expect(Process::path(base_path())->env($env)->run([PHP_BINARY, 'artisan', 'route:cache'])->successful())->toBeTrue();

        $script = 'require "vendor/autoload.php"; $app = require "bootstrap/app.php";'
            .'$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();'
            .'echo json_encode([$app->routesAreCached(), ...array_map(fn ($key) => app("router")->getBindingCallback($key) !== null, ["collection", "color_set", "product_type"])]);';
        $result = Process::path(base_path())->env($env)->run([PHP_BINARY, '-r', $script]);

        expect(json_decode($result->output()))->toBe([true, true, true, true]);
    } finally {
        @unlink($cache);
    }
});
