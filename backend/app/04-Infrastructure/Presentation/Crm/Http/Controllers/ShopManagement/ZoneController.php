<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateZone\CreateZoneUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeleteZone\DeleteZoneInput;
use App\Application\Contexts\Crm\ShopManagement\DeleteZone\DeleteZoneUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetZone\GetZoneInput;
use App\Application\Contexts\Crm\ShopManagement\GetZone\GetZoneUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListZones\ListZonesUseCase;
use App\Application\Contexts\Crm\ShopManagement\ToggleZoneActive\ToggleZoneActiveInput;
use App\Application\Contexts\Crm\ShopManagement\ToggleZoneActive\ToggleZoneActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdateZone\UpdateZoneUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListZonesRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StoreZoneRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdateZoneRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class ZoneController
{
    public function index(
        ListZonesRequest $request,
        ListZonesUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $zone,
        GetZoneUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetZoneInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $zone,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreZoneRequest $request,
        CreateZoneUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateZoneRequest $request,
        string $zone,
        UpdateZoneUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $zone,
        DeleteZoneUseCase $useCase,
    ) {
        $useCase->execute(new DeleteZoneInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $zone,
        ));

        return api()
            ->success()
            ->setDescription('Zone deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $zone,
        ToggleZoneActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleZoneActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $zone,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
