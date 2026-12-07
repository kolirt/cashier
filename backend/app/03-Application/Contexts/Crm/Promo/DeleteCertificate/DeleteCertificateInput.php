<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\DeleteCertificate;

final readonly class DeleteCertificateInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
