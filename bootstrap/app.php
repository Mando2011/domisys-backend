<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| 🔁 Redirection automatique HTTPS → HTTP (en local)
|--------------------------------------------------------------------------
| Laravel 11 ne gère pas SSL avec "php artisan serve".
| Si une requête arrive en HTTPS, on redirige vers HTTP pour éviter
| les erreurs "Invalid request (Unsupported SSL request)".
|
| ⚠️ Cette logique ne s’applique qu’en environnement local.
| En production, il faut laisser HTTPS actif.
*/
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    $httpUrl = 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    header('Location: ' . $httpUrl, true, 301);
    exit();
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Middleware API (Laravel 11)
        // IMPORTANT : ne rien mettre ici qui bloque les routes publiques comme /auth/login
        $middleware->api([
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
