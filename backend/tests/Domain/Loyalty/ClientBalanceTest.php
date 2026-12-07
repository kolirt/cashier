<?php

declare(strict_types=1);

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Domain\Promo\ValueObjects\Cents;

function makeBalance(): ClientBalance
{
    return ClientBalance::open(ClientId::generate(), BalanceTypeId::generate());
}

it('opens with a zero balance', function () {
    expect(makeBalance()->getBalance()->getValue())->toBe(0);
});

it('credits and debits the balance', function () {
    $balance = makeBalance();

    expect($balance->credit(Cents::fromInt(500))->getValue())->toBe(500)
        ->and($balance->debit(Cents::fromInt(200))->getValue())->toBe(300)
        ->and($balance->getBalance()->getValue())->toBe(300);
});

it('rejects debiting more than the balance', function () {
    $balance = makeBalance();
    $balance->credit(Cents::fromInt(100));

    $balance->debit(Cents::fromInt(101));
})->throws(DomainException::class);
