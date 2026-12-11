<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS in production
        if (config('app.force_https', false) || ! config('app.debug')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        $this->loadConfigOverrides();
        $this->logRememberMeLogins();
    }

    /**
     * Log when a remember-me cookie signs a user back in after their session
     * expired, so we can tell whether a device (e.g. a home-screen web app on
     * an old iPad) is keeping that cookie across restarts.
     */
    protected function logRememberMeLogins(): void
    {
        Event::listen(Login::class, function (Login $event) {
            $guard = Auth::guard($event->guard);

            // An interactive login with remember=true also fires this event;
            // only the cookie path sets viaRemember().
            if (! $guard instanceof SessionGuard || ! $guard->viaRemember()) {
                return;
            }

            Log::info('User re-authenticated from remember-me cookie', [
                'user_id' => $event->user->getAuthIdentifier(),
                'user_agent' => request()->userAgent(),
            ]);
        });
    }

    /**
     * Load configuration overrides from storage/app/config/ if they exist.
     */
    protected function loadConfigOverrides(): void
    {
        $overrideDir = storage_path('app/config');

        if (! is_dir($overrideDir)) {
            return;
        }

        $configFiles = glob($overrideDir.'/*.php');

        foreach ($configFiles as $file) {
            $configName = basename($file, '.php');
            $overrideConfig = require $file;

            if (is_array($overrideConfig)) {
                config([
                    $configName => array_replace_recursive(
                        config($configName, []),
                        $overrideConfig
                    ),
                ]);
            }
        }
    }
}
