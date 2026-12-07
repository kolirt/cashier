<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientTransaction\ClientTransactionRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Domain\Loyalty\Entities\ClientTransaction\ClientTransaction;
use App\Domain\Loyalty\Entities\ClientTransaction\Enums\TransactionType;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionAmount;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionNote;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionSource;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\Ulid;

/**
 * The loyalty ledger: the single place balances move. Each operation adjusts a
 * client's balance for a program and appends an immutable transaction carrying
 * a snapshot of the balance after the move.
 *
 * Callers MUST run these inside `TransactionInterface::execute()` — the
 * balance is loaded `lockForUpdate()` and the transaction line depends on the
 * committed adjustment.
 */
final readonly class LoyaltyLedger
{
    public function __construct(
        private BalanceTypeRepositoryInterface $balanceTypes,
        private ClientBalanceRepositoryInterface $balances,
        private ClientTransactionRepositoryInterface $transactions,
    ) {}

    public function credit(
        ClientId $clientId,
        BalanceTypeId $balanceTypeId,
        Cents $amount,
        TransactionType $type,
        ?string $source = null,
        ?string $note = null,
        ?Ulid $orderId = null,
    ): ClientBalance {
        $balance = $this->loadOrOpen($clientId, $balanceTypeId);

        $after = $balance->credit($amount);

        $this->balances->save($balance);

        $this->transactions->save(ClientTransaction::record(
            balanceId: $balance->getId(),
            type: $type,
            amount: TransactionAmount::fromInt($amount->getValue()),
            balanceAfter: $after,
            orderId: $orderId,
            source: TransactionSource::fromOptionalString($source),
            note: TransactionNote::fromOptionalString($note),
        ));

        return $balance;
    }

    public function debit(
        ClientId $clientId,
        BalanceTypeId $balanceTypeId,
        Cents $amount,
        TransactionType $type,
        ?string $source = null,
        ?string $note = null,
        ?Ulid $orderId = null,
    ): ClientBalance {
        $balance = $this->loadOrOpen($clientId, $balanceTypeId);

        $after = $balance->debit($amount);

        $this->balances->save($balance);

        $this->transactions->save(ClientTransaction::record(
            balanceId: $balance->getId(),
            type: $type,
            amount: TransactionAmount::fromInt(-$amount->getValue()),
            balanceAfter: $after,
            orderId: $orderId,
            source: TransactionSource::fromOptionalString($source),
            note: TransactionNote::fromOptionalString($note),
        ));

        return $balance;
    }

    /**
     * Accrue the order reward across every active program of the region.
     * Programs with a zero reward for this total are skipped.
     *
     * @return list<ClientBalance>
     */
    public function rewardForOrder(
        ClientId $clientId,
        RegionId $regionId,
        Cents $orderTotal,
        ?Ulid $orderId = null,
    ): array {
        $touched = [];

        foreach ($this->balanceTypes->activeForRegion($regionId) as $balanceType) {
            $reward = $balanceType->orderReward($orderTotal);

            if ($reward->getValue() < 1) {
                continue;
            }

            $touched[] = $this->credit(
                clientId: $clientId,
                balanceTypeId: $balanceType->getId(),
                amount: $reward,
                type: TransactionType::OrderReward,
                source: 'order',
                orderId: $orderId,
            );
        }

        return $touched;
    }

    private function loadOrOpen(ClientId $clientId, BalanceTypeId $balanceTypeId): ClientBalance
    {
        $balance = $this->balances->lockForUpdate()->findFor($clientId, $balanceTypeId);

        return $balance ?? ClientBalance::open($clientId, $balanceTypeId);
    }
}
