<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Orders;

use App\Application\Contexts\Crm\Orders\GetOrder\GetOrderInput;
use App\Application\Contexts\Crm\Orders\GetOrder\GetOrderUseCase;
use App\Application\Contexts\Crm\Orders\ListOrders\ListOrdersUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Orders\ListOrdersRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class OrderController
{
    public function index(
        ListOrdersRequest $request,
        ListOrdersUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $order,
        GetOrderUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetOrderInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $order,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
