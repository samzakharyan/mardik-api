<?php

declare(strict_types=1);

namespace App\Core\Contracts;

use App\Core\Enums\Locale;
use Illuminate\Http\Request;

interface LocaleResolverInterface
{
    public function resolve(Request $request): Locale;

    public function default(): Locale;
}
