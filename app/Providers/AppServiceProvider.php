<?php

namespace App\Providers;

use App\Contracts\PurchasePolicy;
use App\Contracts\PurchaseReviewNotifier;
use App\Http\Responses\FilamentLogoutResponse;
use App\Models\ReadingProgress;
use App\Observers\ReadingProgressObserver;
use App\Policies\ApprovedPurchasePolicy;
use App\Services\Purchases\FilamentPurchaseReviewNotifier;
use App\Services\Ssr\CachedHttpGateway;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as FilamentLogoutResponseContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Inertia\Ssr\Gateway;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PurchasePolicy::class, ApprovedPurchasePolicy::class);
        $this->app->bind(PurchaseReviewNotifier::class, FilamentPurchaseReviewNotifier::class);
        $this->app->bind(FilamentLogoutResponseContract::class, FilamentLogoutResponse::class);
        $this->app->singleton(CachedHttpGateway::class);
        $this->app->bind(Gateway::class, CachedHttpGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        ReadingProgress::observe(ReadingProgressObserver::class);

        RateLimiter::for('leitor-pagina', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('leitor-progresso', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));
    }
}
