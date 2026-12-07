<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateStreet\CreateStreetUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeleteStreet\DeleteStreetInput;
use App\Application\Contexts\Crm\ShopManagement\DeleteStreet\DeleteStreetUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetStreet\GetStreetInput;
use App\Application\Contexts\Crm\ShopManagement\GetStreet\GetStreetUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListStreets\ListStreetsUseCase;
use App\Application\Contexts\Crm\ShopManagement\ToggleStreetActive\ToggleStreetActiveInput;
use App\Application\Contexts\Crm\ShopManagement\ToggleStreetActive\ToggleStreetActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdateStreet\UpdateStreetUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListStreetsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StoreStreetRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdateStreetRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class StreetController
{
    public function index(
        ListStreetsRequest $request,
        ListStreetsUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $street,
        GetStreetUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetStreetInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $street,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreStreetRequest $request,
        CreateStreetUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateStreetRequest $request,
        string $street,
        UpdateStreetUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $street,
        DeleteStreetUseCase $useCase,
    ) {
        $useCase->execute(new DeleteStreetInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $street,
        ));

        return api()
            ->success()
            ->setDescription('Street deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $street,
        ToggleStreetActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleStreetActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $street,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
