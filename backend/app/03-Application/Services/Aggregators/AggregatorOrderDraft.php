<?php

declare(strict_types=1);

namespace App\Application\Services\Aggregators;

use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderAddress;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderCustomer;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderDelivery;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderGeo;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;

/**
 * The adapter's normalized output: everything needed to place an internal Order
 * from an aggregator payload. Catalogue lines (mapped to a variation) live in
 * {@see $products}; every code-addressed line (unmapped/default products,
 * per-attribute lines, delivery/surcharge/service-fee) lives in
 * {@see $serviceLines} as `{code, name, price (cents), quantity}` and is emitted
 * to Frontpad verbatim.
 */
final readonly class AggregatorOrderDraft
{
    /**
     * @param  list<OrderProduct>  $products
     * @param  list<array{code: string, name: string, price: int, quantity: int}>  $serviceLines
     */
    public function __construct(
        public ShopId $shopId,
        public RegionId $regionId,
        public KitchenId $kitchenId,
        public OrderCustomer $customer,
        public OrderGeo $geo,
        public OrderAddress $address,
        public OrderDelivery $delivery,
        public OrderPayment $payment,
        public OrderTotals $totals,
        public array $products,
        public array $serviceLines,
    ) {}
}
