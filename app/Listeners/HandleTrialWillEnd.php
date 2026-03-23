<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StripeWebhookReceived;
use App\Models\User;
use App\Notifications\TrialEndingNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleTrialWillEnd implements ShouldQueue
{
    public string $queue = 'webhooks';

    public function handle(StripeWebhookReceived $event): void
    {
        if ($event->stripeEvent->type !== 'customer.subscription.trial_will_end') {
            return;
        }

        $stripeCustomerId = $event->stripeEvent->data->object->customer;
        $user = User::where('stripe_id', $stripeCustomerId)->first();

        if (! $user) {
            Log::warning('Webhook: user not found for trial ending', [
                'stripe_customer_id' => $stripeCustomerId,
            ]);
            return;
        }

        $user->notify(new TrialEndingNotification());

        Log::info('Trial ending notification sent', ['user_id' => $user->id]);
    }
}
