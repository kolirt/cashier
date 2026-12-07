<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetIngredient;

use App\Application\Contexts\Crm\Catalog\Shared\IngredientResponse;
use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetIngredientUseCase
{
    public function __construct(
        private IngredientRepositoryInterface $ingredients,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetIngredientInput $input): IngredientResponse
    {
        $ingredient = $this->ingredients->find(IngredientId::fromString($input->id));

        if (is_null($ingredient)) {
            throw EntityNotFoundException::create('Ingredient', $input->id);
        }

        $region = $this->regions->find($ingredient->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $ingredient->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return IngredientResponse::fromEntity($ingredient);
    }
}
