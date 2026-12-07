<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\CallCenter;

use App\Application\Contexts\Crm\CallCenter\PlaceOrder\PlaceOperatorOrderUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\CallCenter\PlaceOrderRequest;

final readonly class OrderController
{
    public function store(
        PlaceOrderRequest $request,
        PlaceOperatorOrderUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }
}
