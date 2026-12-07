<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Order\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class OrderClientCriteria implements CriteriaInterface
{
    public function __construct(
        public string $clientId,
    ) {}
}
