<?php

declare(strict_types=1);

namespace Tests\Feature\Core;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Contracts\LocaleResolverInterface;
use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class LocalizationTest extends TestCase
{
    private const TEST_URI = '/api/_test/locale';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->get(
            self::TEST_URI,
            static fn (ApiResponseServiceInterface $response): JsonResponse => $response->success(),
        );
    }

    public function test_default_locale_is_armenian(): void
    {
        $this->assertSame(Locale::Hy, $this->app->make(LocaleResolverInterface::class)->default());
    }

    public function test_missing_header_uses_default_locale(): void
    {
        $resolver = $this->app->make(LocaleResolverInterface::class);

        // Request::create() injects "Accept-Language: en-us,en;q=0.5" by default, so drop it explicitly.
        $request = Request::create(self::TEST_URI);
        $request->headers->remove('Accept-Language');

        $this->assertSame($resolver->default(), $resolver->resolve($request));
    }

    #[DataProvider('headerProvider')]
    public function test_accept_language_header_selects_locale(string $header, Locale $expected): void
    {
        $this->getJson(self::TEST_URI, ['Accept-Language' => $header])
            ->assertOk()
            ->assertHeader('Content-Language', $expected->value)
            ->assertJsonPath('message', trans(ResponseMessage::Success->translationKey(), [], $expected->value));

        $this->assertSame($expected->value, App::getLocale());
    }

    /**
     * @return array<string, array{string, Locale}>
     */
    public static function headerProvider(): array
    {
        return [
            'armenian' => ['hy', Locale::Hy],
            'english' => ['en', Locale::En],
            'russian' => ['ru', Locale::Ru],
            'regional variant' => ['ru-RU', Locale::Ru],
            'browser style list' => ['ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7', Locale::Ru],
            'q-values decide order' => ['en;q=0.5, ru;q=0.9', Locale::Ru],
            'unsupported falls through to next' => ['de, en;q=0.5', Locale::En],
            'unsupported only uses default' => ['de', Locale::Hy],
            'garbage uses default' => ['%%%', Locale::Hy],
        ];
    }

    public function test_response_varies_by_accept_language(): void
    {
        $vary = $this->getJson(self::TEST_URI, ['Accept-Language' => 'en'])->headers->get('Vary');

        $this->assertStringContainsString('Accept-Language', (string) $vary);
    }

    public function test_every_locale_has_a_lang_directory(): void
    {
        foreach (Locale::cases() as $locale) {
            $this->assertDirectoryExists(lang_path($locale->value), "Missing lang/{$locale->value} directory.");
        }
    }

    #[DataProvider('localeProvider')]
    public function test_validation_messages_exist_for_every_locale(Locale $locale): void
    {
        $this->assertTrue(
            trans()->hasForLocale('validation.required', $locale->value),
            "Missing validation translations for [{$locale->value}].",
        );
    }

    public function test_validation_messages_differ_per_locale(): void
    {
        $messages = array_map(
            static fn (Locale $locale): string => trans('validation.required', ['attribute' => 'email'], $locale->value),
            Locale::cases(),
        );

        $this->assertCount(count(Locale::cases()), array_unique($messages));
    }

    /**
     * @return array<string, array{Locale}>
     */
    public static function localeProvider(): array
    {
        return array_combine(
            Locale::values(),
            array_map(static fn (Locale $locale): array => [$locale], Locale::cases()),
        );
    }
}
