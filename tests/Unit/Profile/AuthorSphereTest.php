<?php

declare(strict_types=1);

namespace Tests\Unit\Profile;

use App\Core\Enums\Locale;
use App\Modules\Profile\Enums\AuthorSphere;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

final class AuthorSphereTest extends TestCase
{
    public function test_every_sphere_has_a_label_in_every_locale(): void
    {
        foreach (Locale::cases() as $locale) {
            foreach (AuthorSphere::cases() as $sphere) {
                $this->assertTrue(
                    Lang::hasForLocale($sphere->translationKey(), $locale->value),
                    "Missing {$locale->value} label for sphere '{$sphere->value}'.",
                );
            }
        }
    }
}
