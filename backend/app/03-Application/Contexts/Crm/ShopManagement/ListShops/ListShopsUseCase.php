<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListShops;

use App\Application\Contexts\Crm\ShopManagement\ListShops\Response\ShopListResponse;
use App\Application\Interfaces\Repositories\Shop\Criteria\ShopIdsCriteria;
use App\Application\Interfaces\Repositories\Shop\Criteria\ShopIsActiveCriteria;
use App\Application\Interfaces\Repositories\Shop\Criteria\ShopSearchCriteria;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListShopsUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListShopsQuery $query): ShopListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // null = unrestricted (admin / `all` grant); otherwise the user only
        // sees the shops covered by their shop-scoped grants.
        $allowed = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Shops,
            PermissionAction::View,
        );

        if (!is_null($allowed) && $allowed === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Shops->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->shops
            ->withWhenCriteria(
                !is_null($allowed),
                fn () => new ShopIdsCriteria($allowed ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new ShopSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new ShopIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return ShopListResponse::fromResult($result);
    }
}
