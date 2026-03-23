<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\WebhookLog;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Stripe\Event;

class StripeWebhookReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Event $stripeEvent,
        public readonly WebhookLog $webhookLog,
    ) {}
}
