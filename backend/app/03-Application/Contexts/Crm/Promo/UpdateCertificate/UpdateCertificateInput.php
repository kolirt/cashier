<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\UpdateCertificate;

final readonly class UpdateCertificateInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
        public bool $hasCode,
        public ?string $code,
        public bool $hasClientId,
        public ?string $clientId,
        public bool $hasExpiresAt,
        public ?string $expiresAt,
    ) {}
}
