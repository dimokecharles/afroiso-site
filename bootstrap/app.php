<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['area' => \App\Http\Middleware\RequireArea::class, 'student.active' => \App\Http\Middleware\TouchStudent::class]);
        // Someone who is not logged in goes to the student login from portal pages, and to the staff login from the admin panel.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('student', 'student/*') ? route('student.login') : route('login'));
        $middleware->web(append: [
            \App\Http\Middleware\UatGate::class,
            \App\Http\Middleware\TrackPageView::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
