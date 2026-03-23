<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanResource;
use App\Http\Responses\ApiResponse;
use App\Services\PlanService;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    public function __construct(
        private readonly PlanService $planService,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(
            PlanResource::collection(collect($this->planService->all()))
        );
    }
}
