<?php

declare(strict_types=1);

namespace App\Core\Providers;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Contracts\LocaleResolverInterface;
use App\Core\Services\ApiResponseService;
use App\Core\Services\LocaleResolver;
use Illuminate\Support\ServiceProvider;

final class CoreServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        ApiResponseServiceInterface::class => ApiResponseService::class,
        LocaleResolverInterface::class => LocaleResolver::class,
    ];
}
