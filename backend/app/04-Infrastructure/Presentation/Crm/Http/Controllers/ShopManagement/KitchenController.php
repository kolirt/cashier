<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateKitchen\CreateKitchenUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeleteKitchen\DeleteKitchenInput;
use App\Application\Contexts\Crm\ShopManagement\DeleteKitchen\DeleteKitchenUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetKitchen\GetKitchenInput;
use App\Application\Contexts\Crm\ShopManagement\GetKitchen\GetKitchenUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListKitchens\ListKitchensUseCase;
use App\Application\Contexts\Crm\ShopManagement\ToggleKitchenActive\ToggleKitchenActiveInput;
use App\Application\Contexts\Crm\ShopManagement\ToggleKitchenActive\ToggleKitchenActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdateKitchen\UpdateKitchenUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListKitchensRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StoreKitchenRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdateKitchenRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class KitchenController
{
    public function index(
        ListKitchensRequest $request,
        ListKitchensUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $kitchen,
        GetKitchenUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetKitchenInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $kitchen,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreKitchenRequest $request,
        CreateKitchenUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateKitchenRequest $request,
        string $kitchen,
        UpdateKitchenUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $kitchen,
        DeleteKitchenUseCase $useCase,
    ) {
        $useCase->execute(new DeleteKitchenInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $kitchen,
        ));

        return api()
            ->success()
            ->setDescription('Kitchen deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $kitchen,
        ToggleKitchenActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleKitchenActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $kitchen,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
