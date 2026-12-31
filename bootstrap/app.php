<?php

use App\Http\Controllers\Auth\SignupController;
use App\Http\Middleware\AnswerKeptForm;
use App\Http\Middleware\DropLists;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::middleware('web')->prefix('admin')->name('admin.')->group(__DIR__.'/../routes/admin.php'),
    )
    // Live chat: /broadcasting/auth lets a signed-in person listen to their own Pusher channel (routes/channels.php)
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth', 'throttle:120,10,broadcast']])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [DropLists::class, EnsureAccountIsActive::class, SecurityHeaders::class, AnswerKeptForm::class]);
        $middleware->encryptCookies(except: ['fl_theme', 'admin_theme', 'site_theme']); // written by app.js: "dark" or "light"
        $middleware->authenticateSessions(); // a changed password logs out every other browser
        $middleware->alias(['role' => EnsureRole::class, 'admin.active' => EnsureAdminIsActive::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route($request->is('admin', 'admin/*') ? 'admin.login' : 'login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.dashboard') : SignupController::insteadFor($request));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
