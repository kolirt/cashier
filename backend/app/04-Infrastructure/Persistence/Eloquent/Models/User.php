<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserEmail;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserName;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\HashedPassword;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsAdmin;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\SoftphoneLogin;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Infrastructure\Persistence\Eloquent\Factories\UserFactory;
use DateTimeImmutable;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;

class User extends ModelWithUlid implements AuthenticatableContract
{
    use AuthenticatableTrait;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    protected $table = 'users';

    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'password',
        'is_admin',
        'is_active',
        'softphone_login',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function toEntity(): CrmUser
    {
        return new CrmUser(
            id: CrmUserId::fromBinary($this->id),
            name: CrmUserName::fromString($this->name),
            email: CrmUserEmail::fromString($this->email),
            passwordHash: HashedPassword::fromString($this->password),
            isAdmin: IsAdmin::fromBool($this->is_admin),
            isActive: IsActive::fromBool($this->is_active),
            softphoneLogin: is_null($this->softphone_login) ? null : SoftphoneLogin::fromString($this->softphone_login),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
