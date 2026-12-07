<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Clients;

use App\Application\Contexts\Crm\Clients\CreateClient\CreateClientUseCase;
use App\Application\Contexts\Crm\Clients\DeleteClient\DeleteClientInput;
use App\Application\Contexts\Crm\Clients\DeleteClient\DeleteClientUseCase;
use App\Application\Contexts\Crm\Clients\GetClient\GetClientInput;
use App\Application\Contexts\Crm\Clients\GetClient\GetClientUseCase;
use App\Application\Contexts\Crm\Clients\ListClients\ListClientsUseCase;
use App\Application\Contexts\Crm\Clients\ToggleClientActive\ToggleClientActiveInput;
use App\Application\Contexts\Crm\Clients\ToggleClientActive\ToggleClientActiveUseCase;
use App\Application\Contexts\Crm\Clients\UpdateClient\UpdateClientUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Clients\ListClientsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Clients\StoreClientRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Clients\UpdateClientRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class ClientController
{
    public function index(
        ListClientsRequest $request,
        ListClientsUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $client,
        GetClientUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetClientInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $client,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreClientRequest $request,
        CreateClientUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateClientRequest $request,
        string $client,
        UpdateClientUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $client,
        DeleteClientUseCase $useCase,
    ) {
        $useCase->execute(new DeleteClientInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $client,
        ));

        return api()
            ->success()
            ->setDescription('Client deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $client,
        ToggleClientActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleClientActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $client,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
