<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordPtBr extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $resetUrl = $this->resetUrl($notifiable);
        $expireMinutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Redefinição de senha — KN Cosméticos')
            ->view('emails.reset-password', [
                'user' => $notifiable,
                'url' => $resetUrl,
                'expireMinutes' => $expireMinutes,
            ]);
    }
}
