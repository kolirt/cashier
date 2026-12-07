<?php

declare(strict_types=1);

namespace App\Application\Services\Frontpad;

use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use Illuminate\Support\Facades\Log;

/**
 * Translates an Order aggregate into the Frontpad `new_order` payload. Product
 * lines are mapped by the catalog variation's Frontpad article (`frontpad_id`);
 * lines without a code are skipped (and logged). The kitchen supplies the
 * affiliate/point that separate shops inside a single Frontpad account.
 */
final readonly class FrontpadOrderPayloadBuilder
{
    public function __construct(
        private ProductVariationRepositoryInterface $variations,
        private KitchenRepositoryInterface $kitchens,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Order $order): array
    {
        $customer = $order->getCustomer();
        $address = $order->getAddress();

        $codes = [];
        $counts = [];
        $prices = [];

        foreach ($order->getProducts() as $product) {
            /** @var OrderProduct $product */
            $variation = $this->variations->find($product->productVariationId);
            $article = $variation?->getFrontpadId()?->getValue();

            if (is_null($article)) {
                Log::warning('Frontpad: order line skipped — no frontpad article', [
                    'order_id' => $order->getId()->getValueAsString(),
                    'variation_id' => $product->productVariationId->getValueAsString(),
                ]);

                continue;
            }

            $codes[] = (string) $article;
            $counts[] = $product->quantity;
            $prices[] = $this->money($product->unitPrice->getValue());
        }

        // Aggregator (Glovo/Bolt) orders append synthetic lines addressed by a
        // direct Frontpad code — unmapped/default products, per-attribute lines,
        // and the delivery/surcharge/service-fee service positions. Their unit
        // price is already in cents.
        foreach ($order->getAggregatorServiceLines() ?? [] as $line) {
            $code = (string) ($line['code'] ?? '');

            if ($code === '') {
                continue;
            }

            $codes[] = $code;
            $counts[] = (int) ($line['quantity'] ?? 1);
            $prices[] = $this->money((int) ($line['price'] ?? 0));
        }

        $payload = [
            'name' => $customer->firstName ?? '',
            'phone' => $customer->phone,
            'product' => $codes,
            'product_kol' => $counts,
            'product_price' => $prices,
        ];

        [$affiliate, $point] = $this->kitchenRouting($order);

        if (!is_null($affiliate)) {
            $payload['affiliate'] = $affiliate;
        }

        if (!is_null($point)) {
            $payload['point'] = $point;
        }

        $this->putIfNotBlank($payload, 'street', $address->street);
        $this->putIfNotBlank($payload, 'home', $address->house);
        $this->putIfNotBlank($payload, 'apart', $address->flat);
        $this->putIfNotBlank($payload, 'pod', $address->porch);
        $this->putIfNotBlank($payload, 'et', $address->floor);
        $this->putIfNotBlank($payload, 'code', $address->code);
        $this->putIfNotBlank($payload, 'descr', $address->comment);
        $this->putIfNotBlank($payload, 'mail', $customer->email);

        $discount = $order->getTotals()->discount->getValue();

        if ($discount > 0) {
            $payload['sale_amount'] = $this->money($discount);
        }

        $hookStatus = config('frontpad.hook_status', []);

        if (is_array($hookStatus) && $hookStatus !== []) {
            $payload['hook_status'] = array_values($hookStatus);
        }

        return $payload;
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function kitchenRouting(Order $order): array
    {
        $kitchenId = $order->getKitchenId();

        if (is_null($kitchenId)) {
            return [null, null];
        }

        $kitchen = $this->kitchens->find($kitchenId);

        if (is_null($kitchen)) {
            return [null, null];
        }

        return [
            $kitchen->getFrontpadAffiliate()?->getValue(),
            $kitchen->getFrontpadPoint()?->getValue(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function putIfNotBlank(array &$payload, string $key, ?string $value): void
    {
        if (!is_null($value) && trim($value) !== '') {
            $payload[$key] = $value;
        }
    }

    /**
     * Convert integer cents to a Frontpad money string (major units, 2 dp).
     */
    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
