<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\ClientBalance;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientBalance\Traits\ClientBalanceGuards;
use App\Domain\Loyalty\Entities\ClientBalance\ValueObjects\ClientBalanceId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A client's standing balance for a single loyalty program. The current value
 * is a running total; every change is journalled as a ClientTransaction.
 */
final class ClientBalance extends Entity
{
    use ClientBalanceGuards;

    public function __construct(
        protected ClientBalanceId $id,
        protected ClientId $clientId,
        protected BalanceTypeId $balanceTypeId,
        protected Cents $balance,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function open(
        ClientId $clientId,
        BalanceTypeId $balanceTypeId,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ClientBalanceId::generate(),
            clientId: $clientId,
            balanceTypeId: $balanceTypeId,
            balance: Cents::fromInt(0),
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    /**
     * Increase the balance and return the resulting value.
     */
    public function credit(Cents $amount): Cents
    {
        $result = Cents::fromInt($this->balance->getValue() + $amount->getValue());

        $this->changeBalance($result);

        return $result;
    }

    /**
     * Decrease the balance (guarded against overdraft) and return the result.
     */
    public function debit(Cents $amount): Cents
    {
        $this->guardSufficientFor($amount);

        $result = Cents::fromInt($this->balance->getValue() - $amount->getValue());

        $this->changeBalance($result);

        return $result;
    }

    protected function changeable(): array
    {
        return ['balance'];
    }
}
