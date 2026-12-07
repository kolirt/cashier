<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ListFiscalConditions;

use App\Application\Contexts\Crm\Fiscal\ListFiscalConditions\Response\FiscalConditionListResponse;
use App\Application\Interfaces\Repositories\FiscalCondition\Criteria\FiscalConditionShopCriteria;
use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListFiscalConditionsUseCase
{
    public function __construct(
        private FiscalConditionRepositoryInterface $conditions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListFiscalConditionsQuery $query): FiscalConditionListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Fiscal,
            PermissionAction::View,
        );

        // Restricted user with no shop grant sees nothing.
        if (!is_null($allowedShops) && $allowedShops === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Fiscal->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->conditions
            ->withWhenCriteria(
                !is_null($allowedShops),
                fn () => new FiscalConditionShopCriteria($allowedShops ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new FiscalConditionShopCriteria([(string) $query->shopId]),
            )
            ->paginate($query->page, $query->perPage);

        return FiscalConditionListResponse::fromResult($result);
    }
}
