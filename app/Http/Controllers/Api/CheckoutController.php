<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscribeRequest;
use App\Http\Responses\ApiResponse;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function store(SubscribeRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->subscribed('default')) {
            return ApiResponse::error('You already have an active subscription. Use swap instead.', statusCode: 422);
        }

        try {
            $url = $this->subscriptionService->createCheckoutSession(
                $user,
                $request->validated('plan'),
                $request->validated('interval'),
            );

            return ApiResponse::success(
                ['checkout_url' => $url],
                'Checkout session created.'
            );
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), statusCode: 422);
        } catch (ApiErrorException $e) {
            return ApiResponse::error('Unable to create checkout session.', statusCode: 500);
        }
    }
}
