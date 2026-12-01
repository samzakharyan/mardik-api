<?php

declare(strict_types=1);

namespace Tests\Feature\Core;

use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ApiExceptionHandlingTest extends TestCase
{
    private const SECRET = 'database password is hunter2';

    private const RETRY_AFTER_SECONDS = 60;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->prefix('api/_test')->group(function (): void {
            Route::post('validation', static fn (Request $request): array => $request->validate(['email' => ['required', 'email']]));
            Route::get('authentication', static fn () => throw new AuthenticationException);
            Route::get('authorization', static fn () => throw new AuthorizationException);
            Route::get('model', static fn () => throw (new ModelNotFoundException)->setModel(User::class));
            Route::get('throttle', static fn () => throw new ThrottleRequestsException(headers: ['Retry-After' => self::RETRY_AFTER_SECONDS]));
            Route::get('crash', static fn () => throw new RuntimeException(self::SECRET));
        });

        Route::get('_test/web-crash', static fn () => throw new RuntimeException(self::SECRET));
    }

    public function test_validation_error_returns_422_with_field_errors(): void
    {
        $this->postJson('/api/_test/validation', [], ['Accept-Language' => Locale::En->value])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertExactJson([
                'success' => false,
                'message' => trans(ResponseMessage::ValidationFailed->translationKey(), [], Locale::En->value),
                'data' => null,
                'errors' => ['email' => [trans('validation.required', ['attribute' => 'email'], Locale::En->value)]],
                'meta' => null,
            ]);
    }

    public function test_validation_errors_are_translated(): void
    {
        $this->postJson('/api/_test/validation', [], ['Accept-Language' => Locale::Ru->value])
            ->assertJsonPath('message', trans(ResponseMessage::ValidationFailed->translationKey(), [], Locale::Ru->value))
            ->assertJsonPath('errors.email.0', trans(
                'validation.required',
                ['attribute' => trans('validation.attributes.email', [], Locale::Ru->value)],
                Locale::Ru->value,
            ));
    }

    public function test_authentication_error_returns_401(): void
    {
        $this->assertError($this->getJson('/api/_test/authentication'), Response::HTTP_UNAUTHORIZED, ResponseMessage::Unauthenticated);
    }

    public function test_authorization_error_returns_403(): void
    {
        $this->assertError($this->getJson('/api/_test/authorization'), Response::HTTP_FORBIDDEN, ResponseMessage::Forbidden);
    }

    public function test_missing_model_returns_404(): void
    {
        $this->assertError($this->getJson('/api/_test/model'), Response::HTTP_NOT_FOUND, ResponseMessage::NotFound);
    }

    public function test_unknown_route_returns_404_in_requested_language(): void
    {
        $response = $this->getJson('/api/does-not-exist', ['Accept-Language' => Locale::Ru->value]);

        $this->assertError($response, Response::HTTP_NOT_FOUND, ResponseMessage::NotFound, Locale::Ru);
        $response->assertHeader('Content-Language', Locale::Ru->value);
    }

    public function test_wrong_http_method_returns_405(): void
    {
        $this->assertError($this->getJson('/api/_test/validation'), Response::HTTP_METHOD_NOT_ALLOWED, ResponseMessage::MethodNotAllowed);
    }

    public function test_throttle_returns_429_and_keeps_retry_after_header(): void
    {
        $response = $this->getJson('/api/_test/throttle');

        $this->assertError($response, Response::HTTP_TOO_MANY_REQUESTS, ResponseMessage::TooManyRequests);
        $response->assertHeader('Retry-After', (string) self::RETRY_AFTER_SECONDS);
    }

    public function test_unexpected_error_returns_500_without_leaking_details(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/_test/crash');

        $this->assertError($response, Response::HTTP_INTERNAL_SERVER_ERROR, ResponseMessage::ServerError);
        $this->assertStringNotContainsString(self::SECRET, (string) $response->getContent());
    }

    public function test_unexpected_error_shows_details_in_debug_mode(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/_test/crash')
            ->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR)
            ->assertJsonPath('message', self::SECRET)
            ->assertJsonStructure(['exception', 'trace']);
    }

    public function test_non_api_request_keeps_default_rendering(): void
    {
        config(['app.debug' => false]);

        $response = $this->get('/_test/web-crash');

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $this->assertStringNotContainsString('"success"', (string) $response->getContent());
    }

    public function test_every_status_maps_to_a_message(): void
    {
        $this->assertSame(ResponseMessage::RequestFailed, ResponseMessage::fromStatus(Response::HTTP_BAD_REQUEST));
        $this->assertSame(ResponseMessage::ServerError, ResponseMessage::fromStatus(Response::HTTP_SERVICE_UNAVAILABLE));
    }

    private function assertError(
        TestResponse $response,
        int $status,
        ResponseMessage $message,
        ?Locale $locale = null,
    ): void {
        $response->assertStatus($status)->assertExactJson([
            'success' => false,
            'message' => trans($message->translationKey(), [], ($locale ?? Locale::from(config('app.locale')))->value),
            'data' => null,
            'errors' => null,
            'meta' => null,
        ]);
    }
}
