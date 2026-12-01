<?php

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
        $middleware->alias([
            'aktiv' => \App\Http\Middleware\NurAktive::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('anmelden'));
        $middleware->redirectUsersTo(fn () => route('start'));
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Zu grosser Upload: zurueck mit verstaendlicher Meldung statt Fehlerseite 413
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            // Hier laeuft noch keine Sitzung (Pruefung vor allen anderen Schritten): Meldung ueber die Adresse weitergeben
            $zurueck = preg_replace('/([?&])zu_gross=1(&|$)/', '$1', url()->previous());
            $zurueck = rtrim($zurueck, '?&');

            return redirect()->to($zurueck.(str_contains($zurueck, '?') ? '&' : '?').'zu_gross=1');
        });
    })->create();
