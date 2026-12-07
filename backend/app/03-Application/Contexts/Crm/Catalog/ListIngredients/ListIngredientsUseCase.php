<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListIngredients;

use App\Application\Contexts\Crm\Catalog\ListIngredients\Response\IngredientListResponse;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientIsActiveCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientRegionCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientScopeCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientSearchCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientShopCriteria;
use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListIngredientsUseCase
{
    public function __construct(
        private IngredientRepositoryInterface $ingredients,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListIngredientsQuery $query): IngredientListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // An ingredient is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Catalog->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->ingredients
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new IngredientScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new IngredientRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new IngredientShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new IngredientSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new IngredientIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return IngredientListResponse::fromResult($result);
    }
}
