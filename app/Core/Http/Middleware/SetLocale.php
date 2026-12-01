<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Contracts\LocaleResolverInterface;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class SetLocale
{
    private const REQUEST_HEADER = 'Accept-Language';

    private const RESPONSE_HEADER = 'Content-Language';

    public function __construct(
        private LocaleResolverInterface $localeResolver,
        private Application $app,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->localeResolver->resolve($request);

        $this->app->setLocale($locale->value);

        $response = $next($request);

        $response->headers->set(self::RESPONSE_HEADER, $locale->value);
        $response->setVary(self::REQUEST_HEADER, false);

        return $response;
    }
}
