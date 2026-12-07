<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Certificate\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class CertificateIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
