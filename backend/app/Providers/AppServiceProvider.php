<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url').'/reset-password?token='.$token.'&email='.$notifiable->getEmailForPasswordReset();
        });

        // Regra de senha única para cadastro e redefinição (RF01, 2026-09-02):
        // 8 a 128 caracteres, com maiúscula, minúscula e número.
        Password::defaults(fn () => Password::min(8)->max(128)->mixedCase()->numbers());
    }
}
