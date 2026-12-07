<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\ClientTransaction\ClientTransactionRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\ClientTransaction\ClientTransaction;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ClientBalanceModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientTransactionModel;
use App\Shared\PaginatedResult;
use Illuminate\Database\Query\Builder as QueryBuilder;

final class EloquentClientTransactionRepository extends EloquentRepository implements ClientTransactionRepositoryInterface
{
    public function save(ClientTransaction $transaction): void
    {
        if ($transaction->isCreated()) {
            ClientTransactionModel::query()->create([
                'id' => $transaction->getId()->getValueAsBinary(),
                'balance_id' => $transaction->getBalanceId()->getValueAsBinary(),
                'type' => $transaction->getType(),
                'amount' => $transaction->getAmount()->getValue(),
                'balance_after' => $transaction->getBalanceAfter()->getValue(),
                'order_id' => $transaction->getOrderId()?->getValueAsBinary(),
                'source' => $transaction->getSource()?->getValue(),
                'note' => $transaction->getNote()?->getValue(),
            ]);
        }

        $transaction->markAsPersisted();
    }

    public function paginateForClient(ClientId $clientId, int $page, int $perPage): PaginatedResult
    {
        $query = ClientTransactionModel::query()
            ->whereIn('balance_id', $this->balanceIdsSubquery($clientId))
            ->orderByDesc('created_at');

        $total = $query->count();

        $items = $query
            ->forPage($page, $perPage)
            ->get()
            ->map(fn (ClientTransactionModel $model) => $model->toEntity())
            ->all();

        return new PaginatedResult(
            items: $items,
            total: $total,
            page: $page,
            perPage: $perPage,
        );
    }

    public function latestForClient(ClientId $clientId, int $limit): array
    {
        return ClientTransactionModel::query()
            ->whereIn('balance_id', $this->balanceIdsSubquery($clientId))
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (ClientTransactionModel $model) => $model->toEntity())
            ->all();
    }

    protected function model(): string
    {
        return ClientTransactionModel::class;
    }

    private function balanceIdsSubquery(ClientId $clientId): callable
    {
        return function (QueryBuilder $sub) use ($clientId) {
            $sub->select('id')
                ->from(ClientBalanceModel::table())
                ->where('client_id', $clientId->getValueAsBinary());
        };
    }
}
