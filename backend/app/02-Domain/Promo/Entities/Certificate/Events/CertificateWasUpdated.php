<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Certificate\Events;

use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Shared\Events\Event;

final readonly class CertificateWasUpdated extends Event
{
    public function __construct(
        public Certificate $certificate,
    ) {
        parent::__construct();
    }
}
