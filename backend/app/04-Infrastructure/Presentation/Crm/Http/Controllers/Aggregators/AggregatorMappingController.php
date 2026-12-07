<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Aggregators;

use App\Application\Contexts\Crm\Aggregators\CreateMapping\CreateAggregatorMappingUseCase;
use App\Application\Contexts\Crm\Aggregators\DeleteMapping\DeleteAggregatorMappingInput;
use App\Application\Contexts\Crm\Aggregators\DeleteMapping\DeleteAggregatorMappingUseCase;
use App\Application\Contexts\Crm\Aggregators\ListMappings\ListAggregatorMappingsUseCase;
use App\Application\Contexts\Crm\Aggregators\UpdateMapping\UpdateAggregatorMappingUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators\ListAggregatorMappingsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators\StoreAggregatorMappingRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators\UpdateAggregatorMappingRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class AggregatorMappingController
{
    public function index(
        ListAggregatorMappingsRequest $request,
        ListAggregatorMappingsUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toInput()))
            ->render();
    }

    public function store(
        StoreAggregatorMappingRequest $request,
        CreateAggregatorMappingUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateAggregatorMappingRequest $request,
        string $mapping,
        UpdateAggregatorMappingUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput($mapping));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $mapping,
        DeleteAggregatorMappingUseCase $useCase,
    ) {
        $useCase->execute(new DeleteAggregatorMappingInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $mapping,
        ));

        return api()
            ->success()
            ->setDescription('Mapping deleted')
            ->render();
    }
}
