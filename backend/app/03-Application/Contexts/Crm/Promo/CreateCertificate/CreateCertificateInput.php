<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\CreateCertificate;

final readonly class CreateCertificateInput
{
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public ?string $clientId,
        public ?string $code,
        public int $nominal,
        public ?string $expiresAt,
    ) {}
}
