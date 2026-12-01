<?php

declare(strict_types=1);

namespace Tests\Feature\Core;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\App;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ApiResponseServiceTest extends TestCase
{
    private ApiResponseServiceInterface $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(ApiResponseServiceInterface::class);
    }

    public function test_success_returns_standard_envelope(): void
    {
        $response = TestResponse::fromBaseResponse(
            $this->service->success(JsonResource::make(['id' => 1])),
        );

        $response->assertStatus(Response::HTTP_OK)
            ->assertExactJson([
                'success' => true,
                'message' => __(ResponseMessage::Success->translationKey()),
                'data' => ['id' => 1],
                'errors' => null,
                'meta' => null,
            ]);
    }

    public function test_success_without_data_returns_null_data(): void
    {
        TestResponse::fromBaseResponse($this->service->success())
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('data', null);
    }

    public function test_created_returns_201(): void
    {
        TestResponse::fromBaseResponse($this->service->created(JsonResource::make(['id' => 7])))
            ->assertStatus(Response::HTTP_CREATED)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', __(ResponseMessage::Created->translationKey()))
            ->assertJsonPath('data.id', 7);
    }

    public function test_paginated_returns_items_and_meta(): void
    {
        $paginator = new LengthAwarePaginator(
            items: [['id' => 1], ['id' => 2]],
            total: 5,
            perPage: 2,
            currentPage: 1,
        );

        TestResponse::fromBaseResponse($this->service->paginated($paginator, JsonResource::class))
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('data', [['id' => 1], ['id' => 2]])
            ->assertJsonPath('meta', [
                'current_page' => 1,
                'per_page' => 2,
                'total' => 5,
                'last_page' => 3,
            ])
            ->assertJsonPath('errors', null);
    }

    public function test_error_returns_errors_and_status(): void
    {
        $errors = ['email' => ['The email field is required.']];

        TestResponse::fromBaseResponse(
            $this->service->error(ResponseMessage::ValidationFailed, Response::HTTP_UNPROCESSABLE_ENTITY, $errors),
        )
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertExactJson([
                'success' => false,
                'message' => __(ResponseMessage::ValidationFailed->translationKey()),
                'data' => null,
                'errors' => $errors,
                'meta' => null,
            ]);
    }

    #[DataProvider('localeProvider')]
    public function test_message_is_translated_to_current_locale(string $locale): void
    {
        App::setLocale($locale);

        $expected = trans(ResponseMessage::NotFound->translationKey(), [], $locale);

        TestResponse::fromBaseResponse($this->service->error(ResponseMessage::NotFound, Response::HTTP_NOT_FOUND))
            ->assertJsonPath('message', $expected);
    }

    #[DataProvider('localeProvider')]
    public function test_every_message_has_translation_in_every_locale(string $locale): void
    {
        foreach (ResponseMessage::cases() as $message) {
            $key = $message->translationKey();

            $this->assertTrue(
                trans()->hasForLocale($key, $locale),
                "Missing translation [{$key}] for locale [{$locale}].",
            );
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function localeProvider(): array
    {
        return array_combine(Locale::values(), array_map(static fn (string $locale): array => [$locale], Locale::values()));
    }
}
