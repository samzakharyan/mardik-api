<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Contracts\RegistrationServiceInterface;
use App\Modules\Auth\Contracts\UsernameGeneratorInterface;
use App\Modules\Auth\DTOs\UsernameSettings;
use App\Modules\Auth\Services\RegistrationService;
use App\Modules\Auth\Services\UsernameGenerator;
use Illuminate\Config\Repository as Config;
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
        UsernameGeneratorInterface::class => UsernameGenerator::class,
    ];

    public function register(): void
    {
        $this->app->singleton(
            UsernameSettings::class,
            fn (): UsernameSettings => UsernameSettings::fromConfig($this->app->make(Config::class)),
        );
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware(self::ROUTE_MIDDLEWARE_GROUP)
            ->prefix(self::ROUTE_PREFIX)
            ->group(self::ROUTES_FILE);
    }
}
