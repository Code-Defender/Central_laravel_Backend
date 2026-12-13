<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/health: unversioned liveness check for monitors, load balancers and both frontends.
 * It deliberately reveals nothing about the environment or configuration. Database and storage
 * checks are added once the backend has a database (M2).
 */
class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return ApiResponse::success([
            'status' => 'ok',
            'service' => 'itrucker-backend',
            'api_versions' => ['v1'],
            'timestamp' => now()->toIso8601ZuluString(),
        ]);
    }
}
