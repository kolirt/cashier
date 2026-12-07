<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Domain\Loyalty\Entities\ClientBalance\ValueObjects\ClientBalanceId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class ClientBalanceModel extends ModelWithUlid
{
    protected $table = 'client_balances';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'client_id',
        'balance_type_id',
        'balance',
    ];

    protected $casts = [
        'balance' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): ClientBalance
    {
        return new ClientBalance(
            id: ClientBalanceId::fromBinary($this->id),
            clientId: ClientId::fromBinary($this->client_id),
            balanceTypeId: BalanceTypeId::fromBinary($this->balance_type_id),
            balance: Cents::fromInt($this->balance ?? 0),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
