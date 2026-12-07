<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\ClientReceiver\ClientReceiverRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Infrastructure\Persistence\Eloquent\Models\ClientReceiverModel;

final class EloquentClientReceiverRepository implements ClientReceiverRepositoryInterface
{
    public function forClient(ClientId $clientId): array
    {
        return ClientReceiverModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->orderByDesc('is_default')
            ->get()
            ->map(fn (ClientReceiverModel $model) => $model->toReadArray())
            ->all();
    }
}
