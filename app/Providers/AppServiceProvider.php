<?php

namespace App\Providers;

use App\Auth\SiadinStudentProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Model::preventLazyLoading(! $this->app->isProduction());

        $this->configureRateLimiting();

        Auth::provider('siadin', function ($app, array $config) {
            return new SiadinStudentProvider();
        });

        if (config('app.use_cpanel')) $this->app->usePublicPath(base_path(config('app.cpanel_public_path')));
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api-wide', function (Request $request) {
            if (app()->environment('local', 'testing')) {
                return Limit::none();
            }

            return Limit::perMinute(300)->by($request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            if (app()->environment('local', 'testing')) {
                return Limit::none();
            }

            return [
                Limit::perMinute(5)->by($request->input('identifier').'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        RateLimiter::for('vote', function (Request $request) {
            if (app()->environment('local', 'testing')) {
                return Limit::none();
            }

            $key = $request->user('api')?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(10)->by($key);
        });
    }
}
