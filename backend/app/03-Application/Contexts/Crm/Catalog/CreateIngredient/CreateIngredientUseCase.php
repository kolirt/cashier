<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateIngredient;

use App\Application\Contexts\Crm\Catalog\Shared\IngredientResponse;
use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Ingredient\Contexts\IngredientCrmContext;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreateIngredientUseCase
{
    public function __construct(
        private IngredientRepositoryInterface $ingredients,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateIngredientInput $input): IngredientResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // An ingredient is created under a region, so the grant is checked by the
        // region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $ingredient = $this->transaction->execute(function () use ($input, $regionId) {
            $ingredient = IngredientCrmContext::create(
                regionId: $regionId,
                frontpadId: FrontpadId::optionalFromInt($input->frontpadId),
                externalCodes: ExternalCodes::fromOptionalArray($input->externalCodes),
                name: TranslatableString::fromArray($input->name),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
            )->getIngredient();

            $this->ingredients->save($ingredient);

            return $ingredient;
        });

        $this->eventDispatcher->dispatchAll([$ingredient]);

        return IngredientResponse::fromEntity($ingredient);
    }
}
