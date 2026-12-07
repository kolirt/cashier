<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\CallCenter;

use App\Application\Contexts\Crm\CallCenter\GetClientCard\GetClientCardUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\CallCenter\ClientCardRequest;

final readonly class ClientCardController
{
    public function show(
        ClientCardRequest $request,
        GetClientCardUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
