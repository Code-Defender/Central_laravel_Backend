<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_reports_ok_in_the_standard_envelope(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJsonStructure([
                'success',
                'data' => ['status', 'service', 'api_versions', 'timestamp'],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'ok',
                    'service' => 'itrucker-backend',
                    'api_versions' => ['v1'],
                ],
            ]);

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/',
            $response->json('data.timestamp'),
        );
    }

    public function test_health_endpoint_answers_json_even_without_an_accept_header(): void
    {
        $this->get('/api/health')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('success', true);
    }

    public function test_health_endpoint_does_not_reveal_environment_details(): void
    {
        $body = $this->getJson('/api/health')->getContent();

        foreach (['testing', 'debug', 'APP_', 'sqlite', 'php'] as $secretish) {
            $this->assertStringNotContainsStringIgnoringCase($secretish, $body);
        }
    }

    public function test_health_endpoint_is_rate_limited(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', '60');
    }

    public function test_framework_liveness_route_is_available(): void
    {
        $this->get('/up')->assertOk();
    }
}
