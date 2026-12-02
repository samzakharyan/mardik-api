<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Contracts\RegistrationServiceInterface;
use App\Modules\Auth\Services\RegistrationService;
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
    ];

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
