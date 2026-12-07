<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListPaymentMethods;

use App\Application\Contexts\Crm\ShopManagement\ListPaymentMethods\Response\PaymentMethodListResponse;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodIsActiveCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodRegionCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodScopeCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodSearchCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodShopCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListPaymentMethodsUseCase
{
    public function __construct(
        private PaymentMethodRepositoryInterface $paymentMethods,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListPaymentMethodsQuery $query): PaymentMethodListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A payment method is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::PaymentMethods,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::PaymentMethods,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::PaymentMethods->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->paymentMethods
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new PaymentMethodScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new PaymentMethodRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new PaymentMethodShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new PaymentMethodSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new PaymentMethodIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return PaymentMethodListResponse::fromResult($result);
    }
}
