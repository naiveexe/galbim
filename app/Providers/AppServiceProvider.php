<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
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
        Mail::extend('resend_api', fn (array $config) => new \App\Mail\ResendApiTransport((string) ($config['key'] ?? '')));

        // Cookie sesi hanya lewat https, tidak bisa dibaca JavaScript, dan tidak ikut ke situs lain
        if (str_starts_with((string) config('app.url'), 'https://') && ! $this->app->runningInConsole()) {
            config(['session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax']);
        }

        // Email "lupa password" dalam Bahasa Indonesia
        ResetPassword::toMailUsing(function ($user, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);

            return (new MailMessage)
                ->subject('Reset your password - Galbim Downloader')
                ->greeting('Hi, '.$user->name.'!')
                ->line('We received a request to reset the password for your Galbim account.')
                ->action('Reset password', $url)
                ->line('This link expires in 60 minutes.')
                ->line('If you didn’t request this, you can safely ignore this email. Your current password stays the same.')
                ->salutation('Cheers, Galbim Downloader');
        });
    }
}
