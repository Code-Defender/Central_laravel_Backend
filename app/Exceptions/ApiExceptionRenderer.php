<?php

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every exception on an API request in the standard error envelope (see ApiResponse).
 *
 * Laravel has already converted model-not-found and authorization exceptions into HTTP
 * exceptions before this runs. Reporting/logging is unaffected: this only shapes the response.
 */
final class ApiExceptionRenderer
{
    /** Machine-readable codes for the HTTP statuses the API uses. */
    private const CODES = [
        400 => 'bad_request',
        401 => 'unauthenticated',
        403 => 'forbidden',
        404 => 'not_found',
        405 => 'method_not_allowed',
        409 => 'conflict',
        413 => 'payload_too_large',
        415 => 'unsupported_media_type',
        419 => 'session_expired',
        422 => 'validation_failed',
        429 => 'throttled',
        503 => 'service_unavailable',
    ];

    /** Messages that are safe to show for each status (framework messages can reveal internals). */
    private const MESSAGES = [
        400 => 'Bad request.',
        401 => 'Unauthenticated.',
        403 => 'This action is unauthorized.',
        404 => 'Resource not found.',
        405 => 'Method not allowed.',
        409 => 'The request conflicts with the current state of the resource.',
        413 => 'The request is too large.',
        415 => 'Unsupported media type.',
        419 => 'Session expired.',
        429 => 'Too many requests.',
        503 => 'Service unavailable.',
    ];

    public static function appliesTo(Request $request): bool
    {
        return $request->is('api', 'api/*') || $request->expectsJson();
    }

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! self::appliesTo($request) || $e instanceof HttpResponseException) {
            return null; // Not an API request, or the code already built its own response.
        }

        if ($e instanceof ValidationException) {
            return ApiResponse::error($e->getMessage(), self::CODES[422], $e->status, $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::error(self::MESSAGES[401], self::CODES[401], 401);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return ApiResponse::error(
                $this->httpMessage($e, $status),
                self::CODES[$status] ?? 'http_error',
                $status,
                headers: $e->getHeaders(),
            );
        }

        return ApiResponse::error('Server error.', 'server_error', 500, extra: $this->debug($e));
    }

    /**
     * Messages written deliberately by our own code (abort(403, '...')) are shown. Not-found messages
     * are always generic, because the framework's versions name model classes and route paths.
     */
    private function httpMessage(HttpExceptionInterface $e, int $status): string
    {
        $message = $e instanceof Throwable ? $e->getMessage() : '';

        if ($status === 404 || $status === 405 || $message === '' || $e->getPrevious() instanceof ModelNotFoundException) {
            return self::MESSAGES[$status] ?? 'Request failed.';
        }

        return $message;
    }

    /** @return array<string, mixed> */
    private function debug(Throwable $e): array
    {
        if (! config('app.debug')) {
            return [];
        }

        return ['debug' => [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]];
    }
}
