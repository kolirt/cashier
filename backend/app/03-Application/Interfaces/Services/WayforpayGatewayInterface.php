<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;

/**
 * WayForPay hosted-checkout port: build the request payload for an order,
 * verify an inbound webhook signature, and produce the `accept` response.
 */
interface WayforpayGatewayInterface
{
    /**
     * @return array<string, mixed>
     */
    public function buildPayload(Order $order, WayforpayConfig $config, string $merchantDomainName, string $language = 'ua'): array;

    /**
     * @param  array<string, mixed>  $data
     */
    public function verifyCallback(array $data, string $secret): bool;

    /**
     * @return array{orderReference: string, status: string, time: int, signature: string}
     */
    public function acceptResponse(string $orderReference, string $secret): array;
}
