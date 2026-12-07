<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\SmtpConfig;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class ShopModel extends ModelWithUlid
{
    protected $table = 'shops';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'name',
        'type',
        'domain',
        'languages',
        'auth_methods',
        'smtp_config',
        'is_active',
    ];

    protected $casts = [
        'type' => ShopType::class,
        'languages' => 'array',
        'auth_methods' => 'array',
        'smtp_config' => 'encrypted:array',
        'is_active' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Shop
    {
        return new Shop(
            id: ShopId::fromBinary($this->id),
            name: ShopName::fromString($this->name),
            type: $this->type,
            domain: ShopDomain::fromOptionalString($this->domain),
            languages: ShopLanguages::fromArray($this->languages ?? []),
            authMethods: ShopAuthMethods::fromArray($this->auth_methods ?? []),
            smtpConfig: is_null($this->smtp_config) ? null : SmtpConfig::fromArray($this->smtp_config),
            isActive: IsActive::fromBool($this->is_active),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
