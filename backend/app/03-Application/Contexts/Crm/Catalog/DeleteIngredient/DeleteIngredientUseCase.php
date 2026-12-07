<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteIngredient;

use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Ingredient\Contexts\IngredientCrmContext;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteIngredientUseCase
{
    public function __construct(
        private IngredientRepositoryInterface $ingredients,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteIngredientInput $input): void
    {
        $ingredientId = IngredientId::fromString($input->id);

        $ingredient = $this->ingredients->find($ingredientId);

        if (is_null($ingredient)) {
            throw EntityNotFoundException::create('Ingredient', $input->id);
        }

        $region = $this->regions->find($ingredient->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $ingredient->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $ingredient = $this->transaction->execute(function () use ($input, $ingredientId) {
            $ingredient = $this->ingredients->lockForUpdate()->find($ingredientId);

            if (is_null($ingredient)) {
                throw EntityNotFoundException::create('Ingredient', $input->id);
            }

            $this->ingredients->delete($ingredientId);

            return $ingredient;
        });

        (new IngredientCrmContext($ingredient))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$ingredient]);
    }
}
