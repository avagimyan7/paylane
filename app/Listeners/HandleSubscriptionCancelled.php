<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StripeWebhookReceived;
use App\Models\User;
use App\Notifications\SubscriptionCancelledNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleSubscriptionCancelled implements ShouldQueue
{
    public string $queue = 'webhooks';

    public function handle(StripeWebhookReceived $event): void
    {
        if ($event->stripeEvent->type !== 'customer.subscription.deleted') {
            return;
        }

        $stripeCustomerId = $event->stripeEvent->data->object->customer;
        $user = User::where('stripe_id', $stripeCustomerId)->first();

        if (! $user) {
            Log::warning('Webhook: user not found for subscription deleted', [
                'stripe_customer_id' => $stripeCustomerId,
            ]);
            return;
        }

        $user->notify(new SubscriptionCancelledNotification());

        Log::info('Subscription cancelled', ['user_id' => $user->id]);
    }
}
