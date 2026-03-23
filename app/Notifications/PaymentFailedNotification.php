<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentFailedNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Payment Failed')
            ->line('We were unable to process your payment.')
            ->line('Please update your payment method to avoid service interruption.')
            ->action('Update Payment Method', config('app.frontend_url', config('app.url')) . '/billing');
    }
}
