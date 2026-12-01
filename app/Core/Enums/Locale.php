<?php

declare(strict_types=1);

namespace App\Core\Enums;

/**
 * Every language the API supports. Adding a case here (plus its lang/ folder) adds a language.
 */
enum Locale: string
{
    case Hy = 'hy';
    case En = 'en';
    case Ru = 'ru';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
