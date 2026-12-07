<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateOption\CreateOptionUseCase;
use App\Application\Contexts\Crm\Catalog\DeleteOption\DeleteOptionInput;
use App\Application\Contexts\Crm\Catalog\DeleteOption\DeleteOptionUseCase;
use App\Application\Contexts\Crm\Catalog\GetOption\GetOptionInput;
use App\Application\Contexts\Crm\Catalog\GetOption\GetOptionUseCase;
use App\Application\Contexts\Crm\Catalog\ListOptions\ListOptionsUseCase;
use App\Application\Contexts\Crm\Catalog\ToggleOptionActive\ToggleOptionActiveInput;
use App\Application\Contexts\Crm\Catalog\ToggleOptionActive\ToggleOptionActiveUseCase;
use App\Application\Contexts\Crm\Catalog\UpdateOption\UpdateOptionUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\ListOptionsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\StoreOptionRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\UpdateOptionRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class OptionController
{
    public function index(
        ListOptionsRequest $request,
        ListOptionsUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $option,
        GetOptionUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetOptionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $option,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreOptionRequest $request,
        CreateOptionUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateOptionRequest $request,
        string $option,
        UpdateOptionUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $option,
        DeleteOptionUseCase $useCase,
    ) {
        $useCase->execute(new DeleteOptionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $option,
        ));

        return api()
            ->success()
            ->setDescription('Option deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $option,
        ToggleOptionActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleOptionActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $option,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
