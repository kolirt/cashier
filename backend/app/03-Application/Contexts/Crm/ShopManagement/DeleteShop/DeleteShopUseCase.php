<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteShop;

use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteShopUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteShopInput $input): void
    {
        $shopId = ShopId::fromString($input->id);

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Shops,
            PermissionAction::Delete,
            scopeShopId: $shopId,
        );

        $shop = $this->transaction->execute(function () use ($input, $shopId) {
            $shop = $this->shops->lockForUpdate()->find($shopId);

            if (is_null($shop)) {
                throw EntityNotFoundException::create('Shop', $input->id);
            }

            $this->shops->delete($shopId);

            return $shop;
        });

        (new ShopCrmContext($shop))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$shop]);
    }
}
