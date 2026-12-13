<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The single place that builds API JSON bodies, so every endpoint answers in the same shape.
 *
 * Success:   {"success": true,  "data": ..., "message"?: "...", "meta"?: {...}}
 * Error:     {"success": false, "message": "...", "code": "...", "errors"?: {...}}
 */
final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    public static function success(
        mixed $data = null,
        ?string $message = null,
        int $status = 200,
        array $meta = [],
        array $headers = [],
    ): JsonResponse {
        $body = ['success' => true, 'data' => self::resolve($data)];

        if ($message !== null) {
            $body['message'] = $message;
        }

        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return new JsonResponse($body, $status, $headers);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function noContent(): JsonResponse
    {
        return new JsonResponse(null, 204);
    }

    /**
     * A page of results. Pass a resource class to transform each item.
     *
     * @param  class-string<JsonResource>|null  $resource
     */
    public static function paginated(LengthAwarePaginator $paginator, ?string $resource = null, ?string $message = null): JsonResponse
    {
        $items = $resource !== null
            ? $resource::collection($paginator->items())
            : $paginator->items();

        return self::success($items, $message, 200, [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ]);
    }

    /**
     * @param  array<string, array<int, string>>  $errors  field => messages (validation only)
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $extra  additional top-level keys (e.g. debug details outside production)
     */
    public static function error(
        string $message,
        string $code,
        int $status,
        array $errors = [],
        array $headers = [],
        array $extra = [],
    ): JsonResponse {
        $body = ['success' => false, 'message' => $message, 'code' => $code];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return new JsonResponse($body + $extra, $status, $headers);
    }

    private static function resolve(mixed $data): mixed
    {
        return $data instanceof JsonResource ? $data->resolve() : $data;
    }
}
