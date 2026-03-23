<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Services\PlanService;
use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPlanLimit
{
    public function __construct(
        private readonly PlanService $planService,
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Unauthenticated.', statusCode: 401);
        }

        $plan = $this->subscriptionService->getCurrentPlan($user);
        $limit = $this->planService->getProjectLimit($plan);

        if ($limit !== null && $user->projects()->count() >= $limit) {
            return ApiResponse::error(
                "You have reached the project limit for your plan ({$limit} projects).",
                statusCode: 403
            );
        }

        return $next($request);
    }
}
