<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Http\Responses\ApiResponse;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $subscription = $request->user()->subscription('default');

        if (! $subscription) {
            return ApiResponse::error('No active subscription.', statusCode: 404);
        }

        return ApiResponse::success(
            new SubscriptionResource($subscription)
        );
    }

    public function swap(ChangeSubscriptionRequest $request): JsonResponse
    {
        try {
            $this->subscriptionService->swap(
                $request->user(),
                $request->validated('plan'),
                $request->validated('interval'),
            );

            $subscription = $request->user()->subscription('default')->fresh();

            return ApiResponse::success(
                new SubscriptionResource($subscription),
                'Subscription updated successfully.'
            );
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), statusCode: 422);
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), statusCode: 422);
        } catch (ApiErrorException $e) {
            return ApiResponse::error('Unable to update subscription.', statusCode: 500);
        }
    }

    public function cancel(Request $request): JsonResponse
    {
        $subscription = $request->user()->subscription('default');

        if (! $subscription || ! $subscription->valid()) {
            return ApiResponse::error('No active subscription to cancel.', statusCode: 404);
        }

        try {
            $this->subscriptionService->cancel($request->user());
            $subscription->refresh();

            return ApiResponse::success([
                'ends_at' => $subscription->ends_at?->toDateTimeString(),
            ], 'Subscription will be cancelled at the end of the billing period.');
        } catch (ApiErrorException $e) {
            return ApiResponse::error('Unable to cancel subscription.', statusCode: 500);
        }
    }

    public function resume(Request $request): JsonResponse
    {
        $subscription = $request->user()->subscription('default');

        if (! $subscription || ! $subscription->onGracePeriod()) {
            return ApiResponse::error('No subscription to resume.', statusCode: 404);
        }

        try {
            $this->subscriptionService->resume($request->user());

            return ApiResponse::success(
                new SubscriptionResource($subscription->fresh()),
                'Subscription resumed successfully.'
            );
        } catch (ApiErrorException $e) {
            return ApiResponse::error('Unable to resume subscription.', statusCode: 500);
        }
    }
}
