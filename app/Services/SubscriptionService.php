<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Stripe\Exception\ApiErrorException;

class SubscriptionService
{
    public function __construct(
        private readonly PlanService $planService,
    ) {}

    public function createCheckoutSession(User $user, string $plan, string $interval): string
    {
        $priceId = $this->planService->getStripePriceId($plan, $interval);

        if (! $priceId) {
            throw new \InvalidArgumentException('Invalid plan or interval.');
        }

        try {
            $checkout = $user->newSubscription('default', $priceId)
                ->trialDays($this->shouldHaveTrial($user) ? 14 : 0)
                ->checkout([
                    'success_url' => config('app.frontend_url', config('app.url')) . '/billing?success=true',
                    'cancel_url' => config('app.frontend_url', config('app.url')) . '/billing?canceled=true',
                ]);

            return $checkout->url;
        } catch (ApiErrorException $e) {
            Log::error('Stripe checkout error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function swap(User $user, string $plan, string $interval): void
    {
        $priceId = $this->planService->getStripePriceId($plan, $interval);

        if (! $priceId) {
            throw new \InvalidArgumentException('Invalid plan or interval.');
        }

        $newLimit = $this->planService->getProjectLimit($plan);
        $projectCount = $user->projects()->count();

        if ($newLimit !== null && $projectCount > $newLimit) {
            throw new \DomainException(
                "Cannot downgrade: you have {$projectCount} projects but the {$plan} plan allows only {$newLimit}."
            );
        }

        try {
            $user->subscription('default')->swap($priceId);
        } catch (IncompletePayment $e) {
            Log::error('Incomplete payment on swap', ['error' => $e->getMessage()]);
            throw $e;
        } catch (ApiErrorException $e) {
            Log::error('Stripe swap error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function cancel(User $user): void
    {
        try {
            $user->subscription('default')->cancel();
        } catch (ApiErrorException $e) {
            Log::error('Stripe cancel error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function resume(User $user): void
    {
        try {
            $user->subscription('default')->resume();
        } catch (ApiErrorException $e) {
            Log::error('Stripe resume error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getCurrentPlan(User $user): string
    {
        $subscription = $user->subscription('default');

        if (! $subscription || ! $subscription->valid()) {
            return 'free';
        }

        $priceId = $subscription->stripe_price;
        $plan = $this->planService->getPlanByPriceId($priceId);

        return $plan ?? 'free';
    }

    private function shouldHaveTrial(User $user): bool
    {
        return $user->subscriptions()->count() === 0;
    }
}
