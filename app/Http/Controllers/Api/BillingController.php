<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->billingService->getBillingInfo($request->user())
        );
    }

    public function portal(Request $request): JsonResponse
    {
        try {
            $url = $this->billingService->getPortalUrl($request->user());

            return ApiResponse::success(['portal_url' => $url]);
        } catch (ApiErrorException $e) {
            return ApiResponse::error('Unable to create portal session.', statusCode: 500);
        }
    }
}
