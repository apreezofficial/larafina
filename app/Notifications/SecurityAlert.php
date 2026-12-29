<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityAlert extends Notification
{
    public function __construct(public string $event, public ?string $ip, public ?string $agent) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Security alert: {$this->event}")
            ->line("{$this->event} on your account.")
            ->line('Time: '.now()->format('j M Y, H:i T'))
            ->line('IP address: '.($this->ip ?? 'unknown'))
            ->line('Device: '.($this->agent ?? 'unknown'))
            ->line('If this was not you, reset your password now.')
            ->action('Reset password', route('password.request'));
    }
}
