<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Page\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a pages query to the shops a non-admin user is allowed to see.
 * Pages are per-shop only — a region-scoped grant never grants access.
 */
final readonly class PageScopeCriteria implements CriteriaInterface
{
    /**
     * @param  list<string>  $shopIds  Shop ULID strings.
     */
    public function __construct(
        public array $shopIds,
    ) {}
}
