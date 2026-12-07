<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\CallCenter;

use App\Application\Contexts\Crm\CallCenter\CalcCart\CalcCartUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\CallCenter\CalcCartRequest;

final readonly class CartController
{
    public function calc(
        CalcCartRequest $request,
        CalcCartUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
