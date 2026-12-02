<?php

declare(strict_types=1);

namespace App\Modules\Auth\Enums;

/**
 * Account types a user can register as.
 */
enum UserType: string
{
    case Supporter = 'supporter';
    case Author = 'author';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
