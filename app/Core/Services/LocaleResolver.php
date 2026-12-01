<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Contracts\LocaleResolverInterface;
use App\Core\Enums\Locale;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;

/**
 * Picks the best supported locale from the Accept-Language header (q-values and
 * regional variants like "ru-RU" are respected), falling back to the configured default.
 */
final readonly class LocaleResolver implements LocaleResolverInterface
{
    private const DEFAULT_LOCALE_CONFIG_KEY = 'app.locale';

    public function __construct(
        private Config $config,
    ) {}

    public function resolve(Request $request): Locale
    {
        $default = $this->default();

        // Symfony returns the first candidate when nothing matches, so the default goes first.
        $candidates = array_values(array_unique([$default->value, ...Locale::values()]));

        return Locale::tryFrom($request->getPreferredLanguage($candidates) ?? $default->value) ?? $default;
    }

    public function default(): Locale
    {
        return Locale::from($this->config->string(self::DEFAULT_LOCALE_CONFIG_KEY));
    }
}
