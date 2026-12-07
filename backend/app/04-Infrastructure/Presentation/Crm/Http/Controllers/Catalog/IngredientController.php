<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateIngredient\CreateIngredientUseCase;
use App\Application\Contexts\Crm\Catalog\DeleteIngredient\DeleteIngredientInput;
use App\Application\Contexts\Crm\Catalog\DeleteIngredient\DeleteIngredientUseCase;
use App\Application\Contexts\Crm\Catalog\GetIngredient\GetIngredientInput;
use App\Application\Contexts\Crm\Catalog\GetIngredient\GetIngredientUseCase;
use App\Application\Contexts\Crm\Catalog\ListIngredients\ListIngredientsUseCase;
use App\Application\Contexts\Crm\Catalog\ToggleIngredientActive\ToggleIngredientActiveInput;
use App\Application\Contexts\Crm\Catalog\ToggleIngredientActive\ToggleIngredientActiveUseCase;
use App\Application\Contexts\Crm\Catalog\UpdateIngredient\UpdateIngredientUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\ListIngredientsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\StoreIngredientRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\UpdateIngredientRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class IngredientController
{
    public function index(
        ListIngredientsRequest $request,
        ListIngredientsUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $ingredient,
        GetIngredientUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetIngredientInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $ingredient,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreIngredientRequest $request,
        CreateIngredientUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateIngredientRequest $request,
        string $ingredient,
        UpdateIngredientUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $ingredient,
        DeleteIngredientUseCase $useCase,
    ) {
        $useCase->execute(new DeleteIngredientInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $ingredient,
        ));

        return api()
            ->success()
            ->setDescription('Ingredient deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $ingredient,
        ToggleIngredientActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleIngredientActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $ingredient,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
