<?php

declare(strict_types=1);

namespace App\Modules\Auth\DTOs;

use Illuminate\Config\Repository as Config;

/**
 * Typed view of config/username.php.
 */
final readonly class UsernameSettings
{
    private const CONFIG_SEPARATOR = 'username.separator';

    private const CONFIG_FALLBACK_BASE = 'username.fallback_base';

    private const CONFIG_SUFFIX_LENGTH = 'username.suffix_length';

    private const CONFIG_MAX_ATTEMPTS = 'username.max_attempts';

    public function __construct(
        public string $separator,
        public string $fallbackBase,
        public int $suffixLength,
        public int $maxAttempts,
    ) {}

    public static function fromConfig(Config $config): self
    {
        return new self(
            separator: $config->string(self::CONFIG_SEPARATOR),
            fallbackBase: $config->string(self::CONFIG_FALLBACK_BASE),
            suffixLength: $config->integer(self::CONFIG_SUFFIX_LENGTH),
            maxAttempts: max(1, $config->integer(self::CONFIG_MAX_ATTEMPTS)),
        );
    }
}
