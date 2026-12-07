<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateProduct\CreateProductUseCase;
use App\Application\Contexts\Crm\Catalog\DeleteProduct\DeleteProductInput;
use App\Application\Contexts\Crm\Catalog\DeleteProduct\DeleteProductUseCase;
use App\Application\Contexts\Crm\Catalog\GetProduct\GetProductInput;
use App\Application\Contexts\Crm\Catalog\GetProduct\GetProductUseCase;
use App\Application\Contexts\Crm\Catalog\ListProducts\ListProductsUseCase;
use App\Application\Contexts\Crm\Catalog\ToggleProductActive\ToggleProductActiveInput;
use App\Application\Contexts\Crm\Catalog\ToggleProductActive\ToggleProductActiveUseCase;
use App\Application\Contexts\Crm\Catalog\UpdateProduct\UpdateProductUseCase;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\ListProductsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\StoreProductRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\UpdateProductRequest;
use App\Infrastructure\Services\EntityImageResolver;
use App\Infrastructure\Services\FileService;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class ProductController
{
    public function __construct(
        private FileService $files,
        private EntityImageResolver $images,
    ) {}

    public function index(
        ListProductsRequest $request,
        ListProductsUseCase $useCase,
    ) {
        $data = $useCase->execute($request->toQuery())->toArray();

        $data['items'] = array_map(function (array $item) {
            $item['image'] = $this->images->url($item['id'], ProductModel::class);

            return $item;
        }, $data['items']);

        return api()
            ->success()
            ->setData($data)
            ->render();
    }

    public function show(
        Request $request,
        string $product,
        GetProductUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetProductInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $product,
        ));

        return api()
            ->success()
            ->setData($this->withImage($response->toArray()))
            ->render();
    }

    public function store(
        StoreProductRequest $request,
        CreateProductUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        if ($request->hasFile('image')) {
            $this->files->store(
                $request->file('image'),
                Ulid::fromString($response->id)->getValueAsBinary(),
                ProductModel::class,
            );
        }

        return api()
            ->success(201)
            ->setData($this->withImage($response->toArray()))
            ->render();
    }

    public function update(
        UpdateProductRequest $request,
        string $product,
        UpdateProductUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        if ($request->hasFile('image')) {
            $this->files->store(
                $request->file('image'),
                Ulid::fromString($response->id)->getValueAsBinary(),
                ProductModel::class,
            );
        }

        return api()
            ->success()
            ->setData($this->withImage($response->toArray()))
            ->render();
    }

    public function destroy(
        Request $request,
        string $product,
        DeleteProductUseCase $useCase,
    ) {
        $useCase->execute(new DeleteProductInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $product,
        ));

        return api()
            ->success()
            ->setDescription('Product deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $product,
        ToggleProductActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleProductActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $product,
        ));

        return api()
            ->success()
            ->setData($this->withImage($response->toArray()))
            ->render();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withImage(array $data): array
    {
        $data['image'] = $this->images->url((string) $data['id'], ProductModel::class);

        return $data;
    }
}
