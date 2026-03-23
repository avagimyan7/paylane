<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_rejects_invalid_signature(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);

        $response = $this->postJson('/api/webhooks/stripe', [
            'type' => 'customer.subscription.created',
        ], [
            'Stripe-Signature' => 'invalid_signature',
        ]);

        $response->assertStatus(400);
    }

    public function test_webhook_rejects_empty_payload(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);

        $response = $this->postJson('/api/webhooks/stripe', [], [
            'Stripe-Signature' => '',
        ]);

        $response->assertStatus(400);
    }
}
