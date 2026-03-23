<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StripeWebhookReceived;
use App\Models\User;
use App\Notifications\PaymentFailedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleInvoicePaymentFailed implements ShouldQueue
{
    public string $queue = 'webhooks';

    public function handle(StripeWebhookReceived $event): void
    {
        if ($event->stripeEvent->type !== 'invoice.payment_failed') {
            return;
        }

        $stripeCustomerId = $event->stripeEvent->data->object->customer;
        $user = User::where('stripe_id', $stripeCustomerId)->first();

        if (! $user) {
            Log::warning('Webhook: user not found for payment failed', [
                'stripe_customer_id' => $stripeCustomerId,
            ]);
            return;
        }

        $user->notify(new PaymentFailedNotification());

        Log::info('Invoice payment failed', ['user_id' => $user->id]);
    }
}
