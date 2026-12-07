<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateDeliveryMethod\CreateDeliveryMethodUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeleteDeliveryMethod\DeleteDeliveryMethodInput;
use App\Application\Contexts\Crm\ShopManagement\DeleteDeliveryMethod\DeleteDeliveryMethodUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetDeliveryMethod\GetDeliveryMethodInput;
use App\Application\Contexts\Crm\ShopManagement\GetDeliveryMethod\GetDeliveryMethodUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListDeliveryMethods\ListDeliveryMethodsUseCase;
use App\Application\Contexts\Crm\ShopManagement\ToggleDeliveryMethodActive\ToggleDeliveryMethodActiveInput;
use App\Application\Contexts\Crm\ShopManagement\ToggleDeliveryMethodActive\ToggleDeliveryMethodActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdateDeliveryMethod\UpdateDeliveryMethodUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListDeliveryMethodsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StoreDeliveryMethodRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdateDeliveryMethodRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class DeliveryMethodController
{
    public function index(
        ListDeliveryMethodsRequest $request,
        ListDeliveryMethodsUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $deliveryMethod,
        GetDeliveryMethodUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetDeliveryMethodInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $deliveryMethod,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreDeliveryMethodRequest $request,
        CreateDeliveryMethodUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateDeliveryMethodRequest $request,
        string $deliveryMethod,
        UpdateDeliveryMethodUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $deliveryMethod,
        DeleteDeliveryMethodUseCase $useCase,
    ) {
        $useCase->execute(new DeleteDeliveryMethodInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $deliveryMethod,
        ));

        return api()
            ->success()
            ->setDescription('Delivery method deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $deliveryMethod,
        ToggleDeliveryMethodActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleDeliveryMethodActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $deliveryMethod,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
