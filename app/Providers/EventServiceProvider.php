<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\StripeWebhookReceived;
use App\Listeners\HandleInvoicePaymentFailed;
use App\Listeners\HandleInvoicePaymentSucceeded;
use App\Listeners\HandleSubscriptionCancelled;
use App\Listeners\HandleSubscriptionCreated;
use App\Listeners\HandleSubscriptionUpdated;
use App\Listeners\HandleTrialWillEnd;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        StripeWebhookReceived::class => [
            HandleSubscriptionCreated::class,
            HandleSubscriptionUpdated::class,
            HandleSubscriptionCancelled::class,
            HandleInvoicePaymentFailed::class,
            HandleInvoicePaymentSucceeded::class,
            HandleTrialWillEnd::class,
        ],
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
