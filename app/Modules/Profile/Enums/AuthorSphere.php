<?php

declare(strict_types=1);

namespace App\Modules\Profile\Enums;

/**
 * The field an author works in. One per author; supporters have none.
 * Adding a case also needs its label in every lang/<locale>/spheres.php.
 */
enum AuthorSphere: string
{
    private const TRANSLATION_FILE = 'spheres';

    case Podcaster = 'podcaster';
    case Musician = 'musician';
    case Blogger = 'blogger';
    case Journalist = 'journalist';
    case Kitchen = 'kitchen';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function translationKey(): string
    {
        return self::TRANSLATION_FILE.'.'.$this->value;
    }
}
