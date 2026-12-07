<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers;

use App\Application\Contexts\Crm\Example\CreateExample\CreateExampleUseCase;
use App\Application\Contexts\Crm\Example\CreateExample\Response\CreateExampleResponse;
use App\Infrastructure\Presentation\Crm\Http\Requests\Example\CreateExampleRequest;

final readonly class ExampleController
{
    public function store(
        CreateExampleRequest $request,
        CreateExampleUseCase $useCase,
    ) {
        $output = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData(CreateExampleResponse::fromOutput($output)->toArray())
            ->render();
    }
}
