<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Contracts\LoginServiceInterface;
use App\Modules\Auth\Contracts\LogoutServiceInterface;
use App\Modules\Auth\Contracts\RegistrationServiceInterface;
use App\Modules\Auth\Contracts\UsernameGeneratorInterface;
use App\Modules\Auth\DTOs\LoginSettings;
use App\Modules\Auth\DTOs\UsernameSettings;
use App\Modules\Auth\RateLimiting\LoginRateLimiter;
use App\Modules\Auth\Services\LoginService;
use App\Modules\Auth\Services\LogoutService;
use App\Modules\Auth\Services\RegistrationService;
use App\Modules\Auth\Services\UsernameGenerator;
use Illuminate\Config\Repository as Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AuthServiceProvider extends ServiceProvider
{
    private const ROUTE_PREFIX = 'api';

    private const ROUTE_MIDDLEWARE_GROUP = 'api';

    private const ROUTES_FILE = __DIR__.'/../routes/api.php';

    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        RegistrationServiceInterface::class => RegistrationService::class,
        LoginServiceInterface::class => LoginService::class,
        LogoutServiceInterface::class => LogoutService::class,
        UsernameGeneratorInterface::class => UsernameGenerator::class,
    ];

    public function register(): void
    {
        $this->app->singleton(
            UsernameSettings::class,
            fn (): UsernameSettings => UsernameSettings::fromConfig($this->app->make(Config::class)),
        );

        $this->app->singleton(
            LoginSettings::class,
            fn (): LoginSettings => LoginSettings::fromConfig($this->app->make(Config::class)),
        );
    }

    public function boot(): void
    {
        RateLimiter::for(LoginRateLimiter::NAME, $this->app->make(LoginRateLimiter::class)(...));

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware(self::ROUTE_MIDDLEWARE_GROUP)
            ->prefix(self::ROUTE_PREFIX)
            ->group(self::ROUTES_FILE);
    }
}
