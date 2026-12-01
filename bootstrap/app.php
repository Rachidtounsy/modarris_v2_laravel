<?php

use App\Http\Middleware\Gate;
use App\Http\Middleware\LoadUser;
use App\Http\Middleware\PartnerAuth;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\RequireLogin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [LoadUser::class, SecurityHeaders::class]);
        $middleware->alias([
            'login' => RequireLogin::class,
            'admin' => RequireAdmin::class,
            'gate' => Gate::class,
            'partner' => PartnerAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if (!$request->expectsJson()) return response()->view('errors.404', [], 404);
        });
    })->create();
