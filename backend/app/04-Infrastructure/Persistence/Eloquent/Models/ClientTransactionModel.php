<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Loyalty\Entities\ClientBalance\ValueObjects\ClientBalanceId;
use App\Domain\Loyalty\Entities\ClientTransaction\ClientTransaction;
use App\Domain\Loyalty\Entities\ClientTransaction\Enums\TransactionType;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\ClientTransactionId;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionAmount;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionNote;
use App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects\TransactionSource;
use App\Domain\Promo\ValueObjects\Cents;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\Ulid;
use DateTimeImmutable;

class ClientTransactionModel extends ModelWithUlid
{
    protected $table = 'client_transactions';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'balance_id',
        'type',
        'amount',
        'balance_after',
        'order_id',
        'source',
        'note',
    ];

    protected $casts = [
        'type' => TransactionType::class,
        'amount' => 'integer',
        'balance_after' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): ClientTransaction
    {
        return new ClientTransaction(
            id: ClientTransactionId::fromBinary($this->id),
            balanceId: ClientBalanceId::fromBinary($this->balance_id),
            type: $this->type,
            amount: TransactionAmount::fromInt($this->amount),
            balanceAfter: Cents::fromInt($this->balance_after),
            orderId: is_null($this->order_id) ? null : Ulid::fromBinary($this->order_id),
            source: is_null($this->source) ? null : TransactionSource::fromString($this->source),
            note: is_null($this->note) ? null : TransactionNote::fromString($this->note),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
