<?php

namespace App\Providers;

use App\Contracts\RandomOutcomeGenerator;
use App\Services\EmailProviderMock;
use App\Services\MessageProviderFactory;
use App\Services\RandomOutcome;
use App\Services\SmsProviderMock;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RandomOutcomeGenerator::class, RandomOutcome::class);

        $this->app->singleton(SmsProviderMock::class);
        $this->app->singleton(EmailProviderMock::class);

        $this->app->singleton(MessageProviderFactory::class, function ($app) {
            return new MessageProviderFactory([
                'sms' => $app->make(SmsProviderMock::class),
                'email' => $app->make(EmailProviderMock::class),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('notifications', function ($job) {
            return Limit::perMinute(100);
        });
    }
}
