<?php

namespace Tests\Unit;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_wraps_data_and_omits_empty_optional_keys(): void
    {
        $response = ApiResponse::success(['id' => 1]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['success' => true, 'data' => ['id' => 1]], $response->getData(true));
    }

    public function test_success_includes_message_and_meta_when_given(): void
    {
        $body = ApiResponse::success([], 'Saved.', 200, ['total' => 0])->getData(true);

        $this->assertSame(['success' => true, 'data' => [], 'message' => 'Saved.', 'meta' => ['total' => 0]], $body);
    }

    public function test_created_uses_201(): void
    {
        $this->assertSame(201, ApiResponse::created(['id' => 5])->getStatusCode());
    }

    public function test_no_content_uses_204(): void
    {
        $this->assertSame(204, ApiResponse::noContent()->getStatusCode());
    }

    public function test_resources_are_resolved_into_data(): void
    {
        $resource = new class(['id' => 9, 'secret' => 'x']) extends JsonResource
        {
            public function toArray(Request $request): array
            {
                return ['id' => $this->resource['id']];
            }
        };

        $this->assertSame(['success' => true, 'data' => ['id' => 9]], ApiResponse::success($resource)->getData(true));
    }

    public function test_paginated_puts_page_information_in_meta(): void
    {
        $paginator = new LengthAwarePaginator([['id' => 1], ['id' => 2]], 12, 2, 3);

        $this->assertSame([
            'success' => true,
            'data' => [['id' => 1], ['id' => 2]],
            'meta' => ['current_page' => 3, 'last_page' => 6, 'per_page' => 2, 'total' => 12],
        ], ApiResponse::paginated($paginator)->getData(true));
    }

    public function test_error_builds_the_failure_envelope(): void
    {
        $response = ApiResponse::error('Invalid.', 'validation_failed', 422, ['email' => ['Required.']]);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => 'Invalid.',
            'code' => 'validation_failed',
            'errors' => ['email' => ['Required.']],
        ], $response->getData(true));
    }

    public function test_error_omits_errors_key_when_there_are_none(): void
    {
        $this->assertSame(
            ['success' => false, 'message' => 'Nope.', 'code' => 'forbidden'],
            ApiResponse::error('Nope.', 'forbidden', 403)->getData(true),
        );
    }
}
