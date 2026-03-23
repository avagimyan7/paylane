<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;

class BillingService
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function getBillingInfo(User $user): array
    {
        $subscription = $user->subscription('default');
        $plan = $this->subscriptionService->getCurrentPlan($user);

        return [
            'plan' => $plan,
            'pm_type' => $user->pm_type,
            'pm_last_four' => $user->pm_last_four,
            'on_trial' => $subscription?->onTrial() ?? false,
            'trial_ends_at' => $subscription?->trial_ends_at,
            'ends_at' => $subscription?->ends_at,
            'next_payment' => $subscription && ! $subscription->ended()
                ? $subscription->asStripeSubscription()->current_period_end
                : null,
        ];
    }

    public function getPortalUrl(User $user): string
    {
        try {
            return $user->billingPortalUrl(
                config('app.frontend_url', config('app.url')) . '/billing'
            );
        } catch (ApiErrorException $e) {
            Log::error('Stripe portal error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getInvoices(User $user): array
    {
        try {
            return $user->invoices()->map(fn ($invoice) => [
                'id' => $invoice->id,
                'date' => $invoice->date()->toDateTimeString(),
                'total' => $invoice->total(),
                'status' => $invoice->status,
            ])->toArray();
        } catch (ApiErrorException $e) {
            Log::error('Stripe invoices error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
