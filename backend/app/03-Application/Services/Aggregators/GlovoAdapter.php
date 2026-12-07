<?php

declare(strict_types=1);

namespace App\Application\Services\Aggregators;

use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\ShopAggregatorSetting\ShopAggregatorSettingRepositoryInterface;
use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\Ordering\Entities\Order\Enums\DeliveryType;
use App\Domain\Ordering\Entities\Order\Enums\OrderDiscountSource;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderAddress;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderCustomer;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderDelivery;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderGeo;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\Ordering\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use DomainException;

/**
 * Transforms a Glovo order webhook into an internal order draft. Prices arrive
 * in cents already. Catalogue lines that resolve to a variation become real
 * order lines; every other line (direct-code mapping, unmapped→default, and the
 * per-attribute modifiers) plus the delivery/surcharge/service-fee positions
 * become Frontpad service lines. The discount follows the legacy rule:
 * max(0, sum(products) − total_customer_to_pay).
 */
final readonly class GlovoAdapter implements AggregatorAdapterInterface
{
    public function __construct(
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PaymentMethodRepositoryInterface $payments,
        private AggregatorProductMappingRepositoryInterface $mappings,
        private ShopAggregatorSettingRepositoryInterface $settings,
    ) {}

    public function type(): AggregatorType
    {
        return AggregatorType::Glovo;
    }

    public function extractExternalCode(array $payload): ?string
    {
        $code = trim((string) ($payload['order_code'] ?? ''));

        return $code === '' ? null : $code;
    }

    public function isCancellation(array $payload): bool
    {
        return trim((string) ($payload['cancel_reason'] ?? '')) !== '';
    }

    public function parse(array $payload, Shop $shop): AggregatorOrderDraft
    {
        $storeId = trim((string) ($payload['store_id'] ?? ''));

        if ($storeId === '') {
            throw new DomainException('Glovo payload has no store_id.');
        }

        $kitchen = $this->kitchens->findByGlovoStoreId(GlovoStoreId::fromString($storeId));

        if (is_null($kitchen)) {
            throw new DomainException(sprintf('No kitchen mapped to Glovo store "%s".', $storeId));
        }

        $regionId = $kitchen->getRegionId();
        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw new DomainException('Kitchen region not found.');
        }

        if ($region->getShopId()->notEquals($shop->getId())) {
            throw new DomainException('Glovo store belongs to a different shop.');
        }

        $settings = $this->settings->findForShop($shop->getId());
        $defaultCode = $settings?->getDefaultProductCode()?->getValue();

        $products = [];
        $serviceLines = [];
        $subtotal = 0;

        foreach ($this->asList($payload['products'] ?? []) as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $price = (int) ($item['price'] ?? 0);
            $subtotal += $price * $qty;

            $this->resolveLine(
                $shop,
                (string) ($item['id'] ?? ''),
                (string) ($item['name'] ?? ''),
                $price,
                $qty,
                $defaultCode,
                $products,
                $serviceLines,
            );

            foreach ($this->asList($item['attributes'] ?? []) as $attribute) {
                $aQty = max(1, (int) ($attribute['quantity'] ?? 1));
                $aPrice = (int) ($attribute['price'] ?? 0);
                $subtotal += $aPrice * $aQty;

                $this->resolveLine(
                    $shop,
                    (string) ($attribute['id'] ?? ''),
                    (string) ($attribute['name'] ?? ''),
                    $aPrice,
                    $aQty,
                    $defaultCode,
                    $products,
                    $serviceLines,
                );
            }
        }

        $this->appendService($serviceLines, $settings?->getDeliveryCode()?->getValue(), 'Доставка', (int) ($payload['delivery_fee'] ?? 0), false);
        $this->appendService($serviceLines, $settings?->getSurchargeCode()?->getValue(), 'Доплата за мінімальну суму', (int) ($payload['minimum_basket_surcharge'] ?? 0), true);
        $this->appendService($serviceLines, $settings?->getServiceFeeCode()?->getValue(), 'Сервісний збір', (int) ($payload['service_fee'] ?? 0), true);

        $totalToPay = (int) ($payload['total_customer_to_pay'] ?? $subtotal);
        $discount = max(0, $subtotal - $totalToPay);

        $totals = new OrderTotals(
            subtotal: Cents::fromInt($subtotal),
            discount: Cents::fromInt($discount),
            deliveryPrice: Cents::fromInt(0),
            certificateAmount: Cents::fromInt(0),
            bonusAmount: Cents::fromInt(0),
            total: Cents::fromInt(max(0, $totalToPay)),
        );

        $customer = $payload['customer'] ?? [];
        $phone = trim((string) ($customer['phone_number'] ?? ''));

        $payment = $this->resolvePayment($regionId, (string) ($payload['payment_method'] ?? ''), $settings);

        $address = $payload['delivery_address'] ?? [];

        return new AggregatorOrderDraft(
            shopId: $shop->getId(),
            regionId: $regionId,
            kitchenId: $kitchen->getId(),
            customer: new OrderCustomer(
                phone: $phone === '' ? '000000000' : $phone,
                firstName: $this->nullableString($customer['name'] ?? null),
                email: null,
            ),
            geo: new OrderGeo(null, null),
            address: new OrderAddress(
                cityId: null,
                street: $this->nullableString($address['label'] ?? null),
                house: null,
                flat: null,
                porch: null,
                code: $this->nullableString($address['postal_code'] ?? null),
                floor: null,
                comment: $this->nullableString($payload['allergy_info'] ?? null),
            ),
            delivery: new OrderDelivery(DeliveryType::Now),
            payment: $payment,
            totals: $totals,
            products: array_values($products),
            serviceLines: array_values($serviceLines),
        );
    }

    /**
     * @param  list<OrderProduct>  $products
     * @param  list<array{code: string, name: string, price: int, quantity: int}>  $serviceLines
     */
    private function resolveLine(
        Shop $shop,
        string $externalCode,
        string $name,
        int $price,
        int $quantity,
        ?string $defaultCode,
        array &$products,
        array &$serviceLines,
    ): void {
        $externalCode = trim($externalCode);
        $mapping = $externalCode === ''
            ? null
            : $this->mappings->findByExternalCode(AggregatorType::Glovo, $shop->getId(), ExternalCode::fromString($externalCode));

        if (!is_null($mapping) && !is_null($mapping->getProductVariationId())) {
            $products[] = OrderProduct::create(
                productVariationId: $mapping->getProductVariationId(),
                productId: null,
                name: $name,
                unitPrice: Cents::fromInt($price),
                quantity: $quantity,
                total: Cents::fromInt($price * $quantity),
                discountAmount: Cents::fromInt(0),
                discountSource: OrderDiscountSource::None,
                discountSourceId: null,
            );

            return;
        }

        $code = $mapping?->getFrontpadCode()?->getValue() ?? $defaultCode;

        // No mapping and no default code — the line still counts toward the
        // subtotal but has no Frontpad article, so it is not emitted.
        if (is_null($code)) {
            return;
        }

        $serviceLines[] = [
            'code' => $code,
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
        ];
    }

    /**
     * @param  list<array{code: string, name: string, price: int, quantity: int}>  $serviceLines
     */
    private function appendService(array &$serviceLines, ?string $code, string $name, int $amount, bool $strictlyPositive): void
    {
        if (is_null($code)) {
            return;
        }

        if ($strictlyPositive ? $amount <= 0 : $amount === 0) {
            return;
        }

        $serviceLines[] = [
            'code' => $code,
            'name' => $name,
            'price' => $amount,
            'quantity' => 1,
        ];
    }

    private function resolvePayment(
        RegionId $regionId,
        string $glovoMethod,
        ?ShopAggregatorSetting $settings,
    ): OrderPayment {
        $type = strtoupper(trim($glovoMethod)) === 'CASH'
            ? PaymentMethodType::Cash
            : PaymentMethodType::Wayforpay;

        $method = $this->payments->firstForRegion($regionId, $type)
            ?? $this->payments->firstForRegion($regionId, null);

        if (is_null($method)) {
            throw new DomainException('No active payment method configured for the region.');
        }

        return new OrderPayment(
            methodId: $method->getId(),
            code: $method->getType()->getValue(),
            name: $method->getName()->get('uk') ?? $method->getType()->getValue(),
        );
    }

    /**
     * @param  mixed  $value
     * @return list<array<string, mixed>>
     */
    private function asList($value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    private function nullableString(mixed $value): ?string
    {
        if (is_null($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
