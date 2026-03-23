<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Events\StripeWebhookReceived;
use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class WebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature', '');
        $secret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (\UnexpectedValueException $e) {
            Log::error('Stripe webhook: invalid payload', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            Log::error('Stripe webhook: invalid signature', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $log = WebhookLog::create([
            'stripe_event_id' => $event->id,
            'type' => $event->type,
            'payload' => json_decode($payload, true),
        ]);

        try {
            StripeWebhookReceived::dispatch($event, $log);
            $log->update(['processed_at' => now()]);
        } catch (\Exception $e) {
            Log::error('Stripe webhook processing failed', [
                'event_id' => $event->id,
                'error' => $e->getMessage(),
            ]);
            $log->update(['failed_at' => now()]);
        }

        return response()->json(['status' => 'handled']);
    }
}
