<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ClientBalanceModel;

final class EloquentClientBalanceRepository extends EloquentRepository implements ClientBalanceRepositoryInterface
{
    public function findFor(ClientId $clientId, BalanceTypeId $balanceTypeId): ?ClientBalance
    {
        /** @var ClientBalanceModel|null $model */
        $model = $this->query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->where('balance_type_id', $balanceTypeId->getValueAsBinary())
            ->first();

        return $model?->toEntity();
    }

    public function forClient(ClientId $clientId): array
    {
        return ClientBalanceModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->get()
            ->map(fn (ClientBalanceModel $model) => $model->toEntity())
            ->all();
    }

    public function save(ClientBalance $balance): void
    {
        if ($balance->isCreated()) {
            ClientBalanceModel::query()->create([
                'id' => $balance->getId()->getValueAsBinary(),
                'client_id' => $balance->getClientId()->getValueAsBinary(),
                'balance_type_id' => $balance->getBalanceTypeId()->getValueAsBinary(),
                'balance' => $balance->getBalance()->getValue(),
            ]);
        } elseif ($balance->isDirty()) {
            ClientBalanceModel::query()
                ->where('id', $balance->getId()->getValueAsBinary())
                ->update($this->onlyDirty($balance, [
                    'balance' => ['balance' => $balance->getBalance()->getValue()],
                ]));
        }

        $balance->markAsPersisted();
    }

    protected function model(): string
    {
        return ClientBalanceModel::class;
    }
}
