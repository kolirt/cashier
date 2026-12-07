<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Certificate\Events;

use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\ValueObjects\Cents;
use App\Shared\Events\Event;

final readonly class CertificateWasRedeemed extends Event
{
    public function __construct(
        public Certificate $certificate,
        public Cents $amount,
    ) {
        parent::__construct();
    }
}
