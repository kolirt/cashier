<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateRegion\CreateRegionUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeleteRegion\DeleteRegionInput;
use App\Application\Contexts\Crm\ShopManagement\DeleteRegion\DeleteRegionUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetRegion\GetRegionInput;
use App\Application\Contexts\Crm\ShopManagement\GetRegion\GetRegionUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListRegions\ListRegionsUseCase;
use App\Application\Contexts\Crm\ShopManagement\ToggleRegionActive\ToggleRegionActiveInput;
use App\Application\Contexts\Crm\ShopManagement\ToggleRegionActive\ToggleRegionActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdateRegion\UpdateRegionUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListRegionsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StoreRegionRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdateRegionRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class RegionController
{
    public function index(
        ListRegionsRequest $request,
        ListRegionsUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $region,
        GetRegionUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetRegionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $region,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreRegionRequest $request,
        CreateRegionUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateRegionRequest $request,
        string $region,
        UpdateRegionUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $region,
        DeleteRegionUseCase $useCase,
    ) {
        $useCase->execute(new DeleteRegionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $region,
        ));

        return api()
            ->success()
            ->setDescription('Region deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $region,
        ToggleRegionActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleRegionActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $region,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
