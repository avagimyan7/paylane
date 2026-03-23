<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrialEndingNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Your Trial is Ending Soon')
            ->line('Your trial period will end in 3 days.')
            ->line('Please add a payment method to continue using the service.')
            ->action('Add Payment Method', config('app.frontend_url', config('app.url')) . '/billing');
    }
}
