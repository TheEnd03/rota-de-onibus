<?php
use Illuminate\Foundation\Application;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', health: '/up')
    ->withMiddleware(function (Illuminate\Foundation\Configuration\Middleware $middleware) {
        if (getenv('APP_ENV') === 'production' && getenv('DB_CONNECTION') === 'pgsql') {
            $middleware->trustProxies(at: '*', headers: Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);
        }
    })
    ->withExceptions(function (Illuminate\Foundation\Configuration\Exceptions $exceptions) {})
    ->create();
