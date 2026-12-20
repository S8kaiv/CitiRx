<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->environment('production'));

        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $firstName = trim((string) ($notifiable->first_name ?? ''));

            return (new MailMessage)
                ->subject('Verify your CitiRx email address')
                ->greeting($firstName !== '' ? "Hi {$firstName}," : 'Welcome to CitiRx!')
                ->line('Thanks for signing up for CitiRx. Click the button below to confirm your email and unlock your PhLE review workspace.')
                ->action('Verify Email Address', $url)
                ->line('This verification link expires in 60 minutes. If you did not create a CitiRx account, you can safely ignore this email.')
                ->salutation("See you inside,\nThe CitiRx Team");
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $firstName = trim((string) ($notifiable->first_name ?? ''));
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Reset your CitiRx password')
                ->greeting($firstName !== '' ? "Hi {$firstName}," : 'Hello,')
                ->line('We received a request to reset the password for your CitiRx account.')
                ->action('Reset Password', $url)
                ->line('This link expires in '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutes. If you did not request a reset, no action is needed.')
                ->salutation("Stay sharp,\nThe CitiRx Team");
        });
    }
}
