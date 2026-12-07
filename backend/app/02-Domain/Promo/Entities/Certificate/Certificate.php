<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Certificate;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Enums\CertificateStatus;
use App\Domain\Promo\Entities\Certificate\Traits\CertificateGuards;
use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A gift certificate: issued from the CRM with a nominal, carries a spendable
 * balance, optionally expires, and may be issued to a specific client
 * (personal certificate). Redemption happens at checkout (stage 10) via the
 * domain balance model on this entity.
 */
final class Certificate extends Entity
{
    use CertificateGuards;

    public function __construct(
        protected CertificateId $id,
        protected RegionId $regionId,
        protected ?ClientId $clientId,
        protected CertificateCode $code,
        protected Cents $nominal,
        protected Cents $balance,
        protected ?DateTimeImmutable $expiresAt,
        protected CertificateStatus $status,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        RegionId $regionId,
        ?ClientId $clientId,
        CertificateCode $code,
        Cents $nominal,
        ?DateTimeImmutable $expiresAt,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: CertificateId::generate(),
            regionId: $regionId,
            clientId: $clientId,
            code: $code,
            nominal: $nominal,
            balance: $nominal,
            expiresAt: $expiresAt,
            status: CertificateStatus::Active,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    public function isExpiredAt(DateTimeImmutable $moment): bool
    {
        return !is_null($this->expiresAt) && $moment > $this->expiresAt;
    }

    public function isRedeemableAt(DateTimeImmutable $moment): bool
    {
        return $this->status === CertificateStatus::Active
            && !$this->isExpiredAt($moment)
            && $this->balance->getValue() > 0;
    }

    protected function changeable(): array
    {
        return ['code', 'clientId', 'balance', 'expiresAt', 'status'];
    }
}
