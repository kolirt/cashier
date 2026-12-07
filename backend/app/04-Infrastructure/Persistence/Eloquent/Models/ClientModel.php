<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\ValueObjects\BirthDate;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientGoogleId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientNote;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\Clients\Entities\Client\ValueObjects\HashedPassword;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;

class ClientModel extends ModelWithUlid implements Authenticatable
{
    use AuthenticatableTrait;

    protected $table = 'clients';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'shop_id',
        'name',
        'phone',
        'email',
        'password',
        'birth_date',
        'google_id',
        'phone_verified_at',
        'email_verified_at',
        'note',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
        'birth_date' => 'immutable_date',
        'phone_verified_at' => 'immutable_datetime',
        'email_verified_at' => 'immutable_datetime',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Client
    {
        return new Client(
            id: ClientId::fromBinary($this->id),
            shopId: ShopId::fromBinary($this->shop_id),
            name: is_null($this->name) ? null : ClientName::fromString($this->name),
            phone: is_null($this->phone) ? null : ClientPhone::fromString($this->phone),
            email: is_null($this->email) ? null : ClientEmail::fromString($this->email),
            passwordHash: is_null($this->password) ? null : HashedPassword::fromString($this->password),
            birthDate: is_null($this->birth_date) ? null : BirthDate::fromString($this->birth_date->format('Y-m-d')),
            googleId: is_null($this->google_id) ? null : ClientGoogleId::fromString($this->google_id),
            note: is_null($this->note) ? null : ClientNote::fromString($this->note),
            isActive: IsActive::fromBool($this->is_active),
            phoneVerifiedAt: is_null($this->phone_verified_at) ? null : DateTimeImmutable::createFromInterface($this->phone_verified_at),
            emailVerifiedAt: is_null($this->email_verified_at) ? null : DateTimeImmutable::createFromInterface($this->email_verified_at),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
