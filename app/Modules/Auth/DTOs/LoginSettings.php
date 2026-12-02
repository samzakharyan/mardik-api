<?php

declare(strict_types=1);

namespace App\Modules\Auth\DTOs;

use Illuminate\Config\Repository as Config;

/**
 * Typed view of the "login" section of config/auth.php, with out-of-range values clamped.
 */
final readonly class LoginSettings
{
    public const MIN_MAX_ATTEMPTS = 1;

    public const MIN_DECAY_SECONDS = 1;

    private const CONFIG_TOKEN_NAME = 'auth.login.token_name';

    private const CONFIG_MAX_ATTEMPTS = 'auth.login.max_attempts';

    private const CONFIG_DECAY_SECONDS = 'auth.login.decay_seconds';

    public function __construct(
        public string $tokenName,
        public int $maxAttempts,
        public int $decaySeconds,
    ) {}

    public static function fromConfig(Config $config): self
    {
        return new self(
            tokenName: $config->string(self::CONFIG_TOKEN_NAME),
            maxAttempts: max(self::MIN_MAX_ATTEMPTS, $config->integer(self::CONFIG_MAX_ATTEMPTS)),
            decaySeconds: max(self::MIN_DECAY_SECONDS, $config->integer(self::CONFIG_DECAY_SECONDS)),
        );
    }
}
