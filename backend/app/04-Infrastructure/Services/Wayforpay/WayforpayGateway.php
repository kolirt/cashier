<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Wayforpay;

use App\Application\Interfaces\Services\WayforpayGatewayInterface;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;

/**
 * WayForPay hosted-checkout gateway. Ports the legacy CRM contract verbatim:
 * request payload + HMAC-MD5 request signature, webhook signature verification,
 * and the `accept` acknowledgement response. All money crosses to WayForPay in
 * hryvnias (floats), converted from the order's cents.
 */
final class WayforpayGateway implements WayforpayGatewayInterface
{
    private const PURCHASE_URL = 'https://secure.wayforpay.com/pay';

    private const CURRENCY = 'UAH';

    /**
     * Build the hosted-checkout request payload for an order.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(Order $order, WayforpayConfig $config, string $merchantDomainName, string $language = 'ua'): array
    {
        $orderReference = $order->getId()->getValueAsString();
        $orderDate = $order->getCreatedAt()->getTimestamp();
        $amount = self::toHryvnia($order->getTotals()->total->getValue());

        $productName = [];
        $productPrice = [];
        $productCount = [];

        foreach ($order->getProducts() as $product) {
            /** @var OrderProduct $product */
            $productName[] = $product->name;
            $productPrice[] = self::toHryvnia($product->unitPrice->getValue());
            $productCount[] = $product->quantity;
        }

        $signature = $this->requestSignature(
            $config->getMerchantSecret(),
            $config->getMerchantAccount(),
            $merchantDomainName,
            $orderReference,
            $orderDate,
            $amount,
            $productName,
            $productCount,
            $productPrice,
        );

        return [
            'merchantAccount' => $config->getMerchantAccount(),
            'merchantDomainName' => $merchantDomainName,
            'merchantTransactionSecureType' => 'AUTO',
            'merchantSignature' => $signature,
            'orderReference' => $orderReference,
            'orderDate' => $orderDate,
            'orderTimeout' => 600,
            'amount' => $amount,
            'currency' => self::CURRENCY,
            'productName' => $productName,
            'productPrice' => $productPrice,
            'productCount' => $productCount,
            'purchaseUrl' => self::PURCHASE_URL,
            'returnUrl' => 'https://'.$merchantDomainName,
            'transactionType' => 'PURCHASE',
            'language' => $language,
        ];
    }

    /**
     * The request signature: HMAC-MD5 over the fields joined by ';' in the
     * order merchantAccount, merchantDomainName, orderReference, orderDate,
     * amount, currency, then productName / productCount / productPrice.
     *
     * @param  list<string>  $productName
     * @param  list<int>  $productCount
     * @param  list<float>  $productPrice
     */
    public function requestSignature(
        string $secret,
        string $merchantAccount,
        string $merchantDomainName,
        string $orderReference,
        int $orderDate,
        float $amount,
        array $productName,
        array $productCount,
        array $productPrice,
    ): string {
        $fields = [
            $merchantAccount,
            $merchantDomainName,
            $orderReference,
            (string) $orderDate,
            self::num($amount),
            self::CURRENCY,
            ...array_map('strval', $productName),
            ...array_map('strval', $productCount),
            ...array_map(self::num(...), $productPrice),
        ];

        return hash_hmac('md5', implode(';', $fields), $secret);
    }

    /**
     * Verify a webhook signature over merchantAccount, orderReference, amount,
     * currency, authCode, cardPan, transactionStatus, reasonCode.
     *
     * @param  array<string, mixed>  $data
     */
    public function verifyCallback(array $data, string $secret): bool
    {
        $expected = hash_hmac('md5', implode(';', [
            (string) ($data['merchantAccount'] ?? ''),
            (string) ($data['orderReference'] ?? ''),
            (string) ($data['amount'] ?? ''),
            (string) ($data['currency'] ?? ''),
            (string) ($data['authCode'] ?? ''),
            (string) ($data['cardPan'] ?? ''),
            (string) ($data['transactionStatus'] ?? ''),
            (string) ($data['reasonCode'] ?? ''),
        ]), $secret);

        return hash_equals($expected, (string) ($data['merchantSignature'] ?? ''));
    }

    /**
     * The `accept` acknowledgement WayForPay expects in the webhook response.
     *
     * @return array{orderReference: string, status: string, time: int, signature: string}
     */
    public function acceptResponse(string $orderReference, string $secret): array
    {
        $time = time();
        $status = 'accept';

        return [
            'orderReference' => $orderReference,
            'status' => $status,
            'time' => $time,
            'signature' => hash_hmac('md5', implode(';', [$orderReference, $status, (string) $time]), $secret),
        ];
    }

    private static function toHryvnia(int $cents): float
    {
        return round($cents / 100, 2);
    }

    private static function num(float $value): string
    {
        // A stable numeric string for signatures: drop a trailing ".0".
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
