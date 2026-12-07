<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\GetFiscalCondition;

use App\Application\Contexts\Crm\Fiscal\Shared\FiscalConditionResponse;
use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Fiscal\Entities\FiscalCondition\ValueObjects\FiscalConditionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetFiscalConditionUseCase
{
    public function __construct(
        private FiscalConditionRepositoryInterface $conditions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetFiscalConditionInput $input): FiscalConditionResponse
    {
        $condition = $this->conditions->find(FiscalConditionId::fromString($input->id));

        if (is_null($condition)) {
            throw EntityNotFoundException::create('FiscalCondition', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::View,
            scopeShopId: $condition->getShopId(),
        );

        return FiscalConditionResponse::fromEntity($condition);
    }
}
