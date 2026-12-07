<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\PaymentMethod\Contexts\PaymentMethodCrmContext;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\Events\PaymentMethodWasCreated;
use App\Domain\ShopManagement\Entities\PaymentMethod\Events\PaymentMethodWasDeleted;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

function makePaymentMethod(): PaymentMethod
{
    return PaymentMethod::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Готівка', 'en' => 'Cash']),
        type: PaymentMethodType::Cash,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASH'),
        wayforpayConfig: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(10),
    );
}

it('creates a cash payment method under a region', function () {
    $paymentMethod = makePaymentMethod();

    expect($paymentMethod->isCreated())->toBeTrue()
        ->and($paymentMethod->getName()->get('uk'))->toBe('Готівка')
        ->and($paymentMethod->getType())->toBe(PaymentMethodType::Cash)
        ->and($paymentMethod->getCheckboxPaymentType()->getValue())->toBe('CASH')
        ->and($paymentMethod->getWayforpayConfig())->toBeNull()
        ->and($paymentMethod->getSortOrder()->getValue())->toBe(10);
});

it('records a PaymentMethodWasCreated event through the crm context', function () {
    $paymentMethod = PaymentMethodCrmContext::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Картка на сайті']),
        type: PaymentMethodType::CardOnSite,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASHLESS'),
        wayforpayConfig: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getPaymentMethod();

    expect($paymentMethod->releaseEvents()[0])->toBeInstanceOf(PaymentMethodWasCreated::class);
});

it('records a PaymentMethodWasDeleted event carrying the id', function () {
    $paymentMethod = makePaymentMethod();

    (new PaymentMethodCrmContext($paymentMethod))->recordDeleted();

    $events = $paymentMethod->releaseEvents();

    expect($events[0])->toBeInstanceOf(PaymentMethodWasDeleted::class)
        ->and($events[0]->paymentMethodId->equals($paymentMethod->getId()))->toBeTrue();
});

it('rejects an empty payment method name', function () {
    PaymentMethod::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        type: PaymentMethodType::Cash,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASH'),
        wayforpayConfig: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class, 'Назва методу оплати повинна містити хоча б одну локаль.');

it('rejects a wayforpay payment method without merchant config', function () {
    PaymentMethod::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'WayForPay']),
        type: PaymentMethodType::Wayforpay,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASHLESS'),
        wayforpayConfig: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class, 'Метод оплати WayForPay потребує налаштувань merchant.');

it('rejects merchant config on a non-wayforpay payment method', function () {
    PaymentMethod::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Готівка']),
        type: PaymentMethodType::Cash,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASH'),
        wayforpayConfig: new WayforpayConfig('acc', 'secret'),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class, 'Налаштування WayForPay доступні лише для типу wayforpay.');

it('creates a wayforpay payment method with merchant config', function () {
    $paymentMethod = PaymentMethod::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'WayForPay']),
        type: PaymentMethodType::Wayforpay,
        checkboxPaymentType: CheckboxPaymentType::fromString('CASHLESS'),
        wayforpayConfig: WayforpayConfig::fromArray([
            'merchant_account' => 'shop.example.com',
            'merchant_secret' => 'top-secret',
        ]),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );

    expect($paymentMethod->getWayforpayConfig()->getMerchantAccount())->toBe('shop.example.com')
        ->and($paymentMethod->getWayforpayConfig()->getMerchantSecret())->toBe('top-secret');
});

it('round-trips a wayforpay config through fromArray and toArray', function () {
    $config = WayforpayConfig::fromArray([
        'merchant_account' => 'shop.example.com',
        'merchant_secret' => 'top-secret',
    ]);

    expect($config->toArray())->toBe([
        'merchant_account' => 'shop.example.com',
        'merchant_secret' => 'top-secret',
    ]);
});

it('rejects a wayforpay config with an empty merchant account', function () {
    WayforpayConfig::fromArray(['merchant_account' => '', 'merchant_secret' => 'top-secret']);
})->throws(DomainException::class, 'Merchant account WayForPay не може бути порожнім.');

it('rejects a wayforpay config with an empty merchant secret', function () {
    WayforpayConfig::fromArray(['merchant_account' => 'shop.example.com', 'merchant_secret' => '']);
})->throws(DomainException::class, 'Merchant secret WayForPay не може бути порожнім.');
