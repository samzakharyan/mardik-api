<?php

declare(strict_types=1);

namespace App\Modules\Auth\DTOs;

use App\Core\Constants\ValidationLimit;
use Illuminate\Config\Repository as Config;

/**
 * Typed view of config/username.php, with out-of-range values clamped.
 */
final readonly class UsernameSettings
{
    /** Shorter suffixes give too few combinations per name. */
    public const MIN_SUFFIX_LENGTH = 4;

    public const MIN_ATTEMPTS = 1;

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
            suffixLength: min(
                max(self::MIN_SUFFIX_LENGTH, $config->integer(self::CONFIG_SUFFIX_LENGTH)),
                ValidationLimit::USERNAME_MAX_LENGTH,
            ),
            maxAttempts: max(self::MIN_ATTEMPTS, $config->integer(self::CONFIG_MAX_ATTEMPTS)),
        );
    }
}
