<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $projects = $request->user()->projects()->latest()->get();

        return ApiResponse::success(
            ProjectResource::collection($projects)
        );
    }

    public function store(CreateProjectRequest $request): JsonResponse
    {
        $project = $request->user()->projects()->create(
            $request->validated()
        );

        return ApiResponse::success(
            new ProjectResource($project),
            'Project created successfully.',
            201
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $project = $request->user()->projects()->findOrFail($id);
        $project->delete();

        return ApiResponse::success(message: 'Project deleted successfully.');
    }
}
