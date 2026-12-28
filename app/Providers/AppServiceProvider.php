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
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;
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

        $replyTo = config('mail.reply_to.address');

        if (is_string($replyTo) && trim($replyTo) !== '') {
            Mail::alwaysReplyTo(trim($replyTo), config('mail.reply_to.name'));
        }

        ReadingProgress::observe(ReadingProgressObserver::class);

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Redefine a tua palavra-passe')
                ->markdown('notifications.auth.reset-password', [
                    'name' => (string) ($notifiable->name ?? ''),
                    'url' => $url,
                ]);
        });

        RateLimiter::for('leitor-pagina', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('leitor-progresso', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));
    }
}
