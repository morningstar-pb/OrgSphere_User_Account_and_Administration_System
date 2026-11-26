<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtpNotification extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->mailer('smtp')
            ->subject('Your sign-in verification code')
            ->greeting('Verify your sign-in')
            ->line('Use this one-time code to finish signing in to '.config('app.name').':')
            ->line($this->code)
            ->line('The code expires in five minutes and can only be used once.')
            ->line('If you did not try to sign in, you can ignore this email.');
    }
}
