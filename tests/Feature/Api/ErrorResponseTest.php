<?php

namespace Tests\Feature\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Every failure on an /api route must use the error envelope:
 * {"success": false, "message": "...", "code": "...", "errors"?: {...}}
 */
class ErrorResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Throwaway routes that exist only inside this test, under the real `api` middleware group.
        Route::middleware('api')->prefix('api/_test')->group(function () {
            Route::post('/validate', fn (Request $r) => $r->validate(['email' => ['required', 'email']]));
            Route::get('/unauthenticated', fn () => throw new AuthenticationException);
            Route::get('/forbidden', fn () => throw new AuthorizationException);
            Route::get('/abort-forbidden', fn () => abort(403, 'Only company staff may do this.'));
            Route::get('/missing-model', fn () => throw (new ModelNotFoundException)->setModel('App\\Models\\Secret', [7]));
            Route::get('/conflict', fn () => abort(409));
            Route::get('/crash', fn () => throw new RuntimeException('database password is hunter2'));
        });
    }

    public function test_validation_errors_use_the_envelope_with_field_errors(): void
    {
        $this->postJson('/api/_test/validate', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertExactJsonStructure(['success', 'message', 'code', 'errors' => ['email']])
            ->assertJson(['success' => false, 'code' => 'validation_failed']);
    }

    public function test_validation_errors_are_json_even_without_an_accept_header(): void
    {
        $this->post('/api/_test/validate', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed');
    }

    public function test_unauthenticated_requests_get_401(): void
    {
        $this->getJson('/api/_test/unauthenticated')
            ->assertStatus(401)
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.', 'code' => 'unauthenticated']);
    }

    public function test_authorization_failures_get_403(): void
    {
        $this->getJson('/api/_test/forbidden')
            ->assertStatus(403)
            ->assertJson(['success' => false, 'code' => 'forbidden']);
    }

    public function test_deliberate_abort_messages_are_kept(): void
    {
        $this->getJson('/api/_test/abort-forbidden')
            ->assertStatus(403)
            ->assertExactJson(['success' => false, 'message' => 'Only company staff may do this.', 'code' => 'forbidden']);
    }

    public function test_unknown_routes_get_a_generic_404(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'Resource not found.', 'code' => 'not_found']);
    }

    public function test_missing_models_do_not_reveal_class_names(): void
    {
        $response = $this->getJson('/api/_test/missing-model')
            ->assertStatus(404)
            ->assertExactJson(['success' => false, 'message' => 'Resource not found.', 'code' => 'not_found']);

        $this->assertStringNotContainsString('Secret', $response->getContent());
    }

    public function test_wrong_http_method_gets_405(): void
    {
        $this->deleteJson('/api/health')
            ->assertStatus(405)
            ->assertJson(['success' => false, 'code' => 'method_not_allowed']);
    }

    public function test_conflicts_get_409(): void
    {
        $this->getJson('/api/_test/conflict')
            ->assertStatus(409)
            ->assertJson(['success' => false, 'code' => 'conflict']);
    }

    public function test_rate_limited_requests_get_429_with_retry_after(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/health')->assertOk();
        }

        $this->getJson('/api/health')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJson(['success' => false, 'code' => 'throttled']);
    }

    public function test_server_errors_hide_details_when_debug_is_off(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/_test/crash')
            ->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Server error.', 'code' => 'server_error']);

        $this->assertStringNotContainsString('hunter2', $response->getContent());
    }

    public function test_server_errors_include_debug_details_only_when_debug_is_on(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/_test/crash')
            ->assertStatus(500)
            ->assertJsonPath('code', 'server_error')
            ->assertJsonPath('debug.exception', RuntimeException::class);
    }
}
