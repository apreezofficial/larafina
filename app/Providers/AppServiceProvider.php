<?php

namespace App\Providers;

use App\Payments\FakeProvider;
use App\Payments\PaymentProvider;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentProvider::class, function () {
            $provider = config('wallet.provider');

            if ($provider === 'fake' && ! $this->app->isProduction()) {
                return new FakeProvider;
            }

            throw new RuntimeException("No usable payment provider: \"{$provider}\". Add yours in AppServiceProvider.");
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
