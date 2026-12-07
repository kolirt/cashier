<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Certificate\Events;

use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Shared\Events\Event;

final readonly class CertificateWasDeleted extends Event
{
    public function __construct(
        public CertificateId $certificateId,
    ) {
        parent::__construct();
    }
}
