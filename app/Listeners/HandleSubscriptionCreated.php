<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StripeWebhookReceived;
use App\Models\User;
use App\Notifications\PaymentSuccessNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleSubscriptionCreated implements ShouldQueue
{
    public string $queue = 'webhooks';

    public function handle(StripeWebhookReceived $event): void
    {
        if ($event->stripeEvent->type !== 'customer.subscription.created') {
            return;
        }

        $stripeCustomerId = $event->stripeEvent->data->object->customer;
        $user = User::where('stripe_id', $stripeCustomerId)->first();

        if (! $user) {
            Log::warning('Webhook: user not found for subscription created', [
                'stripe_customer_id' => $stripeCustomerId,
            ]);
            return;
        }

        $user->notify(new PaymentSuccessNotification('Your subscription has been activated.'));

        Log::info('Subscription created', ['user_id' => $user->id]);
    }
}
