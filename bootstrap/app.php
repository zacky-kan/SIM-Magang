
<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PaksaJson;
use App\Http\Middleware\SesiAktif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // Middleware untuk halaman web.
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Memastikan seluruh respons API menggunakan JSON.
        $middleware->api(prepend: [
            PaksaJson::class,
        ]);

        // Registrasi alias middleware.
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'sesi.aktif' => SesiAktif::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {

        //
        
    })
    ->create();
