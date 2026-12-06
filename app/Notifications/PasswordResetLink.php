<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class PasswordResetLink extends ResetPassword
{
    protected function resetUrl($notifiable)
    {
        // The fragment is never sent to web servers or in HTTP Referer headers.
        return rtrim(config('auth.password_reset_frontend_url'), '/').'/reset-password#'.http_build_query([
            'token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset(),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject(__('auth.reset_mail_subject'))
            ->line(__('auth.reset_mail_intro'))
            ->action(__('auth.reset_mail_action'), $url)
            ->line(__('auth.reset_mail_expiry', ['minutes' => config('auth.passwords.users.expire')]))
            ->line(__('auth.reset_mail_ignore'));
    }
}
