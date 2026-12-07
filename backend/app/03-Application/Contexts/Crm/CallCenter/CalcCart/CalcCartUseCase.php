<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\CalcCart;

use App\Application\Contexts\Crm\CallCenter\Shared\ManualDiscountResolver;
use App\Application\Contexts\Crm\CallCenter\Shared\OperatorCartAssembler;
use App\Application\Contexts\Crm\CallCenter\Shared\OperatorRegionResolver;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountIsActiveCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountRegionCriteria;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionRegionCriteria;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Services\Cart\CartItem;
use App\Domain\Promo\Services\DiscountCalculator;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Operator cart preview (`cart/calc`). Prices the requested variations through
 * the promo engine, layering an optional operator manual discount (which
 * disables the automatic candidates) and an optional promocode. Read-only —
 * gated by the call-center section (View).
 */
final readonly class CalcCartUseCase
{
    public function __construct(
        private OperatorCartAssembler $assembler,
        private OperatorRegionResolver $regionResolver,
        private ManualDiscountResolver $manualResolver,
        private PromotionRepositoryInterface $promotions,
        private DiscountRepositoryInterface $discounts,
        private PromocodeRepositoryInterface $promocodes,
        private DiscountCalculator $calculator,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(CalcCartInput $input): CalcCartResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::CallCenter,
            PermissionAction::View,
            scopeShopId: $shopId,
        );

        $region = $this->regionResolver->resolve($shopId, $input->regionId);

        [$cart] = $this->assembler->assemble($input->items);

        $manual = $this->manualResolver->resolve(
            $input->manual,
            CrmUserId::fromString($input->actingUserId),
            reasonRequired: false,
        );

        $promocode = $this->resolvePromocode($input, $region);

        $result = $this->calculator->calculate(
            $cart,
            $this->promotions
                ->withCriteria(new PromotionRegionCriteria($region->getId()->getValueAsString()))
                ->withCriteria(new PromotionIsActiveCriteria(true))
                ->get(),
            $this->discounts
                ->withCriteria(new DiscountRegionCriteria($region->getId()->getValueAsString()))
                ->withCriteria(new DiscountIsActiveCriteria(true))
                ->get(),
            $promocode,
            $manual,
            new DateTimeImmutable,
        );

        $items = array_map(
            static fn (CartItem $item) => [
                'variation_id' => $item->variationId->getValueAsString(),
                'unit_price' => $item->unitPrice->getValue(),
                'quantity' => $item->quantity->getValue(),
                'total' => $item->total(),
            ],
            $cart->items,
        );

        $source = $result->winner?->source->getValue()
            ?? (is_null($result->promocode) ? null : $result->promocode->source->getValue());

        return new CalcCartResponse(
            items: array_values($items),
            subtotal: $result->cartTotal,
            discount: $result->totalDiscount,
            discountSource: $source,
            total: $result->payable,
        );
    }

    private function resolvePromocode(CalcCartInput $input, Region $region): ?Promocode
    {
        if (is_null($input->promocode)) {
            return null;
        }

        $promocode = $this->promocodes->findByCode($region->getId(), PromocodeCode::fromString($input->promocode));

        if (is_null($promocode)) {
            throw ValidationException::withMessages(['promocode' => __('orders.promocode_invalid')]);
        }

        return $promocode;
    }
}
