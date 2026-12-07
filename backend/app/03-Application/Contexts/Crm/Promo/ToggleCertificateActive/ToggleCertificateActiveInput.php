<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ToggleCertificateActive;

final readonly class ToggleCertificateActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
