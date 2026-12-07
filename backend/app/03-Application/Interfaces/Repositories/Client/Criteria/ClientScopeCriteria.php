<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Client\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a clients query to the shops a non-admin user may see.
 */
final readonly class ClientScopeCriteria implements CriteriaInterface
{
    /**
     * @param  list<string>  $shopIds  Shop ULID strings.
     */
    public function __construct(
        public array $shopIds,
    ) {}
}
