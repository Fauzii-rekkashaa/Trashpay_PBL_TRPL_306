<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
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
        // Tautan reset sandi di email diarahkan ke halaman web Laravel sendiri
        ResetPassword::createUrlUsing(function ($user, string $token) {
            return url('/reset-password')
                . '?token=' . $token
                . '&email=' . urlencode($user->getEmailForPasswordReset());
        });
    }
}
