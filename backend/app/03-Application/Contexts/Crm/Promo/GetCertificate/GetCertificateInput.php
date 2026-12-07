<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\GetCertificate;

final readonly class GetCertificateInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
