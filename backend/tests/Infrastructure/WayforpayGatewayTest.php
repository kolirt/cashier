<?php

declare(strict_types=1);

use App\Infrastructure\Services\Wayforpay\WayforpayGateway;

it('computes the request signature matching the documented HMAC-MD5 vector', function () {
    $gateway = new WayforpayGateway;

    $secret = 'flk3409refn54t54t*FNJRET';
    $signature = $gateway->requestSignature(
        secret: $secret,
        merchantAccount: 'test_merch_n1',
        merchantDomainName: 'www.market.ua',
        orderReference: 'DH783453',
        orderDate: 1415379863,
        amount: 1547.36,
        productName: ['Процессор', 'Память'],
        productCount: [1, 1],
        productPrice: [1000, 547.36],
    );

    // Recomputed with the same field order (name → count → price).
    $expected = hash_hmac('md5', implode(';', [
        'test_merch_n1',
        'www.market.ua',
        'DH783453',
        '1415379863',
        '1547.36',
        'UAH',
        'Процессор',
        'Память',
        '1',
        '1',
        '1000',
        '547.36',
    ]), $secret);

    expect($signature)->toBe($expected);
});

it('verifies a webhook signature and rejects a tampered one', function () {
    $gateway = new WayforpayGateway;
    $secret = 'secret_key';

    $base = [
        'merchantAccount' => 'test_merch_n1',
        'orderReference' => 'DH783453',
        'amount' => '1547.36',
        'currency' => 'UAH',
        'authCode' => '58936',
        'cardPan' => '44****5359',
        'transactionStatus' => 'Approved',
        'reasonCode' => '1100',
    ];

    $base['merchantSignature'] = hash_hmac('md5', implode(';', [
        $base['merchantAccount'],
        $base['orderReference'],
        $base['amount'],
        $base['currency'],
        $base['authCode'],
        $base['cardPan'],
        $base['transactionStatus'],
        $base['reasonCode'],
    ]), $secret);

    expect($gateway->verifyCallback($base, $secret))->toBeTrue();

    $tampered = $base;
    $tampered['amount'] = '1.00';

    expect($gateway->verifyCallback($tampered, $secret))->toBeFalse();
});

it('signs the accept acknowledgement response', function () {
    $gateway = new WayforpayGateway;
    $secret = 'secret_key';

    $response = $gateway->acceptResponse('DH783453', $secret);

    expect($response['orderReference'])->toBe('DH783453')
        ->and($response['status'])->toBe('accept')
        ->and($response['signature'])->toBe(
            hash_hmac('md5', 'DH783453;accept;'.$response['time'], $secret),
        );
});
