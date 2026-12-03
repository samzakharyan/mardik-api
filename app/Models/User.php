<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Auth\Enums\UserType;
use App\Modules\Profile\Enums\AuthorSphere;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @property int $id
 * @property string $username
 * @property string $full_name
 * @property string $email
 * @property Carbon|CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property UserType $type
 * @property AuthorSphere|null $sphere Author's field; null for supporters.
 * @property string|null $photo Storage path of the profile photo.
 * @property string|null $cover_image Storage path of the author's cover image.
 * @property string|null $business_name Author's business name; when null, full_name is the display name.
 * @property Carbon|CarbonImmutable|null $created_at
 */
#[Table(self::TABLE)]
#[Fillable([self::USERNAME, self::FULL_NAME, self::EMAIL, self::PASSWORD, self::TYPE, self::SPHERE, self::PHOTO, self::COVER_IMAGE, self::BUSINESS_NAME])]
#[Hidden([self::PASSWORD, 'remember_token'])]
class User extends Authenticatable
{
    public const TABLE = 'users';

    public const ID = 'id';

    public const USERNAME = 'username';

    public const FULL_NAME = 'full_name';

    public const EMAIL = 'email';

    public const EMAIL_VERIFIED_AT = 'email_verified_at';

    public const PASSWORD = 'password';

    public const TYPE = 'type';

    public const SPHERE = 'sphere';

    public const PHOTO = 'photo';

    public const COVER_IMAGE = 'cover_image';

    public const BUSINESS_NAME = 'business_name';

    /** @use HasApiTokens<PersonalAccessToken> */
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::EMAIL_VERIFIED_AT => 'datetime',
            self::PASSWORD => 'hashed',
            self::TYPE => UserType::class,
            self::SPHERE => AuthorSphere::class,
        ];
    }
}
