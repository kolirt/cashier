<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Certificate\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter certificates down to those whose region belongs to the given shop
 * (certificate → region → shop).
 */
final readonly class CertificateShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
