<?php

declare(strict_types=1);

namespace App\Modules\Auth\RateLimiting;

use App\Models\User;
use App\Modules\Auth\DTOs\LoginSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Limits login attempts per email + IP pair, so one client cannot brute-force
 * an account and one attacker cannot lock out a user from another IP.
 *
 * It runs before validation, so the email is read from the raw input; it is
 * only used as a cache key and never reaches a service.
 */
final readonly class LoginRateLimiter
{
    public const NAME = 'login';

    private const KEY_SEPARATOR = '|';

    public function __construct(
        private LoginSettings $settings,
    ) {}

    public function __invoke(Request $request): Limit
    {
        $key = Str::transliterate(Str::lower($request->string(User::EMAIL)->toString()))
            .self::KEY_SEPARATOR
            .$request->ip();

        return new Limit($key, $this->settings->maxAttempts, $this->settings->decaySeconds);
    }
}
