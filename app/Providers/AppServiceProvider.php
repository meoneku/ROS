<?php

namespace App\Providers;

use App\Services\BrandConfigService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Guard against N+1 lazy loading in local and test environments.
        Model::preventLazyLoading(! app()->isProduction());

        Schema::defaultStringLength(191);

        RateLimiter::for('guest-order', function (Request $request): Limit {
            $token = (string) $request->route('qrToken', 'unknown');

            return Limit::perMinute(10)->by($request->ip().'|'.$token);
        });

        View::composer(['layouts.*', 'components.layouts.*', 'welcome', 'guest.*', 'staff.*'], function ($view): void {
            $data = $view->getData();
            if (! array_key_exists('brand', $data)) {
                $branch = $data['branch'] ?? $data['activeBranch'] ?? null;
                $view->with('brand', app(BrandConfigService::class)->resolveForBranch($branch));
            }
        });
    }
}
