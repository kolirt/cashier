<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateProductVariation\CreateProductVariationUseCase;
use App\Application\Contexts\Crm\Catalog\DeleteProductVariation\DeleteProductVariationInput;
use App\Application\Contexts\Crm\Catalog\DeleteProductVariation\DeleteProductVariationUseCase;
use App\Application\Contexts\Crm\Catalog\GetProductVariation\GetProductVariationInput;
use App\Application\Contexts\Crm\Catalog\GetProductVariation\GetProductVariationUseCase;
use App\Application\Contexts\Crm\Catalog\ListProductVariations\ListProductVariationsUseCase;
use App\Application\Contexts\Crm\Catalog\ToggleProductVariationActive\ToggleProductVariationActiveInput;
use App\Application\Contexts\Crm\Catalog\ToggleProductVariationActive\ToggleProductVariationActiveUseCase;
use App\Application\Contexts\Crm\Catalog\UpdateProductVariation\UpdateProductVariationUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\ListProductVariationsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\StoreProductVariationRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\UpdateProductVariationRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class ProductVariationController
{
    public function index(
        ListProductVariationsRequest $request,
        ListProductVariationsUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $productVariation,
        GetProductVariationUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetProductVariationInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $productVariation,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreProductVariationRequest $request,
        CreateProductVariationUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateProductVariationRequest $request,
        string $productVariation,
        UpdateProductVariationUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $productVariation,
        DeleteProductVariationUseCase $useCase,
    ) {
        $useCase->execute(new DeleteProductVariationInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $productVariation,
        ));

        return api()
            ->success()
            ->setDescription('Product variation deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $productVariation,
        ToggleProductVariationActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleProductVariationActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $productVariation,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
