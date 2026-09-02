<?php

use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        \Sentry\Laravel\Integration::handles($exceptions);

        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            $isForbidden = $e instanceof AuthorizationException ||
                           $e instanceof AccessDeniedHttpException ||
                           ($e instanceof HttpException && $e->getStatusCode() == 403);

            if ($isForbidden && $request->is('admin', 'admin/*')) {

                Notification::make()
                    ->title('Akses Ditolak')
                    ->body('Anda tidak memiliki akses ke halaman ini.')
                    ->danger()
                    ->send();

                if ($request->is('admin')) {
                    // 2. Manually instantiate the class to completely bypass Livewire
                    return new RedirectResponse(url('/'));
                }

                // 2. Manually instantiate the class to completely bypass Livewire
                return new RedirectResponse(url('/admin'));
            }
        });
    })->create();
