<?php

use App\Http\Middleware\ApplySiteSettings;
use App\Http\Middleware\RequireArea;
use App\Http\Middleware\TouchStudent;
use App\Http\Middleware\TrackPageView;
use App\Http\Middleware\UatGate;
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
        $middleware->alias(['area' => RequireArea::class, 'student.active' => TouchStudent::class]);
        // Someone who is not logged in goes to the student login from portal pages, and to the staff login from the admin panel.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('student', 'student/*') ? route('student.login') : route('login'));
        $middleware->web(append: [
            ApplySiteSettings::class,
            UatGate::class,
            TrackPageView::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
