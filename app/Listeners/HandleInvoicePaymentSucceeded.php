<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StripeWebhookReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleInvoicePaymentSucceeded implements ShouldQueue
{
    public string $queue = 'webhooks';

    public function handle(StripeWebhookReceived $event): void
    {
        if ($event->stripeEvent->type !== 'invoice.payment_succeeded') {
            return;
        }

        Log::info('Invoice payment succeeded', [
            'invoice_id' => $event->stripeEvent->data->object->id,
        ]);
    }
}
