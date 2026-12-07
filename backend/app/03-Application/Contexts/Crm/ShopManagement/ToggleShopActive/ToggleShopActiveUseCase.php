<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleShopActive;

use App\Application\Contexts\Crm\ShopManagement\Shared\ShopResponse;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ToggleShopActiveUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleShopActiveInput $input): ShopResponse
    {
        $shopId = ShopId::fromString($input->id);

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Shops,
            PermissionAction::Update,
            scopeShopId: $shopId,
        );

        $shop = $this->transaction->execute(function () use ($input, $shopId) {
            $shop = $this->shops->lockForUpdate()->find($shopId);

            if (is_null($shop)) {
                throw EntityNotFoundException::create('Shop', $input->id);
            }

            (new ShopCrmContext($shop))
                ->setActive(IsActive::fromBool(!$shop->getIsActive()->getValue()))
                ->recordUpdated();

            $this->shops->save($shop);

            return $shop;
        });

        $this->eventDispatcher->dispatchAll([$shop]);

        return ShopResponse::fromEntity($shop);
    }
}
