<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Unauthenticated.', statusCode: 401);
        }

        $subscription = $user->subscription('default');

        if (! $subscription || ! $subscription->valid()) {
            return ApiResponse::error(
                'Active subscription required.',
                statusCode: 403
            );
        }

        return $next($request);
    }
}
