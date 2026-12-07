<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateCity\CreateCityUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeleteCity\DeleteCityInput;
use App\Application\Contexts\Crm\ShopManagement\DeleteCity\DeleteCityUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetCity\GetCityInput;
use App\Application\Contexts\Crm\ShopManagement\GetCity\GetCityUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListCities\ListCitiesUseCase;
use App\Application\Contexts\Crm\ShopManagement\ToggleCityActive\ToggleCityActiveInput;
use App\Application\Contexts\Crm\ShopManagement\ToggleCityActive\ToggleCityActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdateCity\UpdateCityUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListCitiesRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StoreCityRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdateCityRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class CityController
{
    public function index(
        ListCitiesRequest $request,
        ListCitiesUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $city,
        GetCityUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetCityInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $city,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreCityRequest $request,
        CreateCityUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateCityRequest $request,
        string $city,
        UpdateCityUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $city,
        DeleteCityUseCase $useCase,
    ) {
        $useCase->execute(new DeleteCityInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $city,
        ));

        return api()
            ->success()
            ->setDescription('City deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $city,
        ToggleCityActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleCityActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $city,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
