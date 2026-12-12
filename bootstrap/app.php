<?php

use App\Support\RememberCookieDiagnosis;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Log why a visitor is being sent to the login page. A remember-me
        // cookie that is present here was rejected, and remember_cookie says
        // why; one that is absent was never sent (e.g. lost by the browser
        // across an app restart).
        $middleware->redirectGuestsTo(function (Request $request) {
            $guard = Auth::guard();
            $rememberCookie = $guard instanceof SessionGuard
                ? RememberCookieDiagnosis::reason($request, $guard)
                : null;

            Log::info('Guest redirected to login', [
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
                'has_session_cookie' => $request->cookies->has(config('session.cookie')),
                'has_remember_cookie' => $rememberCookie !== null
                    && $rememberCookie !== RememberCookieDiagnosis::ABSENT,
                'remember_cookie' => $rememberCookie,
            ]);

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
