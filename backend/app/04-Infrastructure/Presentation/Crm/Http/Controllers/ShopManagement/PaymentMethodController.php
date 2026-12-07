<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreatePaymentMethod\CreatePaymentMethodUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeletePaymentMethod\DeletePaymentMethodInput;
use App\Application\Contexts\Crm\ShopManagement\DeletePaymentMethod\DeletePaymentMethodUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetPaymentMethod\GetPaymentMethodInput;
use App\Application\Contexts\Crm\ShopManagement\GetPaymentMethod\GetPaymentMethodUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListPaymentMethods\ListPaymentMethodsUseCase;
use App\Application\Contexts\Crm\ShopManagement\TogglePaymentMethodActive\TogglePaymentMethodActiveInput;
use App\Application\Contexts\Crm\ShopManagement\TogglePaymentMethodActive\TogglePaymentMethodActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdatePaymentMethod\UpdatePaymentMethodUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListPaymentMethodsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StorePaymentMethodRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdatePaymentMethodRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class PaymentMethodController
{
    public function index(
        ListPaymentMethodsRequest $request,
        ListPaymentMethodsUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $paymentMethod,
        GetPaymentMethodUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetPaymentMethodInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $paymentMethod,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StorePaymentMethodRequest $request,
        CreatePaymentMethodUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdatePaymentMethodRequest $request,
        string $paymentMethod,
        UpdatePaymentMethodUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $paymentMethod,
        DeletePaymentMethodUseCase $useCase,
    ) {
        $useCase->execute(new DeletePaymentMethodInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $paymentMethod,
        ));

        return api()
            ->success()
            ->setDescription('Payment method deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $paymentMethod,
        TogglePaymentMethodActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new TogglePaymentMethodActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $paymentMethod,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
