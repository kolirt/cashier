<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\ClientAddress\ClientAddressRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Infrastructure\Persistence\Eloquent\Models\ClientAddressModel;

final class EloquentClientAddressRepository implements ClientAddressRepositoryInterface
{
    public function forClient(ClientId $clientId): array
    {
        return ClientAddressModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->orderByDesc('is_default')
            ->get()
            ->map(fn (ClientAddressModel $model) => $model->toReadArray())
            ->all();
    }
}
