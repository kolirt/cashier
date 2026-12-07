<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Shop\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a shops query to a set of shop ULIDs — used to scope the list to the
 * shops a non-admin user is allowed to see.
 */
final readonly class ShopIdsCriteria implements CriteriaInterface
{
    /**
     * @param  list<string>  $ids  Shop ULID strings.
     */
    public function __construct(
        public array $ids,
    ) {}
}
