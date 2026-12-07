<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Orders\ListOrders;

use App\Application\Contexts\Crm\Orders\ListOrders\Response\OrderListResponse;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderPaymentStatusCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderScopeCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderSearchCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderShopCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderStatusCriteria;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListOrdersUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListOrdersQuery $query): OrderListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // An order is visible when the user may see its shop OR its region.
        // `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Orders,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Orders,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Orders->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->orders
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new OrderScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new OrderShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->status),
                fn () => new OrderStatusCriteria((string) $query->status),
            )
            ->withWhenCriteria(
                !is_null($query->paymentStatus),
                fn () => new OrderPaymentStatusCriteria((string) $query->paymentStatus),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new OrderSearchCriteria((string) $query->search),
            )
            ->paginate($query->page, $query->perPage);

        return OrderListResponse::fromResult($result);
    }
}
