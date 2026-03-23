<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StripeWebhookReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleSubscriptionUpdated implements ShouldQueue
{
    public string $queue = 'webhooks';

    public function handle(StripeWebhookReceived $event): void
    {
        if ($event->stripeEvent->type !== 'customer.subscription.updated') {
            return;
        }

        Log::info('Subscription updated via webhook', [
            'subscription_id' => $event->stripeEvent->data->object->id,
        ]);
    }
}
