<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\Entities\Certificate\Enums\CertificateStatus;
use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class CertificateModel extends ModelWithUlid
{
    protected $table = 'certificates';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'client_id',
        'code',
        'nominal',
        'balance',
        'expires_at',
        'status',
    ];

    protected $casts = [
        'nominal' => 'integer',
        'balance' => 'integer',
        'expires_at' => 'immutable_datetime',
        'status' => CertificateStatus::class,
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Certificate
    {
        return new Certificate(
            id: CertificateId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            clientId: is_null($this->client_id) ? null : ClientId::fromBinary($this->client_id),
            code: CertificateCode::fromString($this->code),
            nominal: Cents::fromInt($this->nominal),
            balance: Cents::fromInt($this->balance),
            expiresAt: is_null($this->expires_at) ? null : DateTimeImmutable::createFromInterface($this->expires_at),
            status: $this->status,
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
