<?php

namespace App\Providers;

use App\Mail\ZeptoMailTransport;
use App\Services\SecurityLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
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
        Event::listen(Login::class, fn (Login $event) => app(SecurityLog::class)->record($event->user, SecurityLog::SIGNED_IN));
        Event::listen(PasswordReset::class, fn (PasswordReset $event) => app(SecurityLog::class)->record($event->user, 'Password reset'));

        Mail::extend('zeptomail', fn (array $config) => new ZeptoMailTransport($config['token'], $config['endpoint']));
    }
}
