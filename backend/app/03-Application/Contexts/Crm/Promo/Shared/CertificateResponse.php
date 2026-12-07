<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\Shared;

use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\Entities\Certificate\Enums\CertificateStatus;
use App\Shared\DTOs\DtoResponse;

final readonly class CertificateResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $regionId,
        public ?string $clientId,
        public string $code,
        public int $nominal,
        public int $balance,
        public ?string $expiresAt,
        public string $status,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Certificate $certificate): self
    {
        return new self(
            id: $certificate->getId()->getValueAsString(),
            regionId: $certificate->getRegionId()->getValueAsString(),
            clientId: $certificate->getClientId()?->getValueAsString(),
            code: $certificate->getCode()->getValue(),
            nominal: $certificate->getNominal()->getValue(),
            balance: $certificate->getBalance()->getValue(),
            expiresAt: $certificate->getExpiresAt()?->format('c'),
            status: $certificate->getStatus()->getValue(),
            isActive: $certificate->getStatus() === CertificateStatus::Active,
            createdAt: $certificate->getCreatedAt()->format('c'),
            updatedAt: $certificate->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'client_id' => $this->clientId,
            'code' => $this->code,
            'nominal' => $this->nominal,
            'balance' => $this->balance,
            'expires_at' => $this->expiresAt,
            'status' => $this->status,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
