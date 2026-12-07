<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\ClientTransaction;

use App\Domain\Loyalty\Entities\ClientBalance\ValueObjects\ClientBalanceId;
use App\Domain\Loyalty\Entities\ClientTransaction\Enums\TransactionType;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\ClientTransactionId;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionAmount;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionNote;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionSource;
use App\Domain\Promo\ValueObjects\Cents;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\Ulid;
use DateTimeImmutable;

/**
 * An immutable ledger line: one balance movement with a snapshot of the
 * balance immediately after it was applied.
 */
final class ClientTransaction extends Entity
{
    public function __construct(
        protected ClientTransactionId $id,
        protected ClientBalanceId $balanceId,
        protected TransactionType $type,
        protected TransactionAmount $amount,
        protected Cents $balanceAfter,
        protected ?Ulid $orderId,
        protected ?TransactionSource $source,
        protected ?TransactionNote $note,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function record(
        ClientBalanceId $balanceId,
        TransactionType $type,
        TransactionAmount $amount,
        Cents $balanceAfter,
        ?Ulid $orderId = null,
        ?TransactionSource $source = null,
        ?TransactionNote $note = null,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ClientTransactionId::generate(),
            balanceId: $balanceId,
            type: $type,
            amount: $amount,
            balanceAfter: $balanceAfter,
            orderId: $orderId,
            source: $source,
            note: $note,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return [];
    }
}
