<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\UpdateCrmUserGrants;

final readonly class GrantSpecInput
{
    /**
     * @param  list<string>  $ids  Shop or region ULIDs; empty for the `all` scope.
     */
    public function __construct(
        public string $section,
        public string $action,
        public string $scope,
        public array $ids,
    ) {}
}
