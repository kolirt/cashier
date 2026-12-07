<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateCategory\CreateCategoryUseCase;
use App\Application\Contexts\Crm\Catalog\DeleteCategory\DeleteCategoryInput;
use App\Application\Contexts\Crm\Catalog\DeleteCategory\DeleteCategoryUseCase;
use App\Application\Contexts\Crm\Catalog\GetCategory\GetCategoryInput;
use App\Application\Contexts\Crm\Catalog\GetCategory\GetCategoryUseCase;
use App\Application\Contexts\Crm\Catalog\ListCategories\ListCategoriesUseCase;
use App\Application\Contexts\Crm\Catalog\ToggleCategoryActive\ToggleCategoryActiveInput;
use App\Application\Contexts\Crm\Catalog\ToggleCategoryActive\ToggleCategoryActiveUseCase;
use App\Application\Contexts\Crm\Catalog\UpdateCategory\UpdateCategoryUseCase;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\ListCategoriesRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\StoreCategoryRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\UpdateCategoryRequest;
use App\Infrastructure\Services\EntityImageResolver;
use App\Infrastructure\Services\FileService;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class CategoryController
{
    public function __construct(
        private FileService $files,
        private EntityImageResolver $images,
    ) {}

    public function index(
        ListCategoriesRequest $request,
        ListCategoriesUseCase $useCase,
    ) {
        $data = $useCase->execute($request->toQuery())->toArray();

        $data['items'] = array_map(function (array $item) {
            $item['image'] = $this->images->url($item['id'], CategoryModel::class);

            return $item;
        }, $data['items']);

        return api()
            ->success()
            ->setData($data)
            ->render();
    }

    public function show(
        Request $request,
        string $category,
        GetCategoryUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetCategoryInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $category,
        ));

        return api()
            ->success()
            ->setData($this->withImage($response->toArray()))
            ->render();
    }

    public function store(
        StoreCategoryRequest $request,
        CreateCategoryUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        if ($request->hasFile('image')) {
            $this->files->store(
                $request->file('image'),
                Ulid::fromString($response->id)->getValueAsBinary(),
                CategoryModel::class,
            );
        }

        return api()
            ->success(201)
            ->setData($this->withImage($response->toArray()))
            ->render();
    }

    public function update(
        UpdateCategoryRequest $request,
        string $category,
        UpdateCategoryUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        if ($request->hasFile('image')) {
            $this->files->store(
                $request->file('image'),
                Ulid::fromString($response->id)->getValueAsBinary(),
                CategoryModel::class,
            );
        }

        return api()
            ->success()
            ->setData($this->withImage($response->toArray()))
            ->render();
    }

    public function destroy(
        Request $request,
        string $category,
        DeleteCategoryUseCase $useCase,
    ) {
        $useCase->execute(new DeleteCategoryInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $category,
        ));

        return api()
            ->success()
            ->setDescription('Category deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $category,
        ToggleCategoryActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleCategoryActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $category,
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
        $data['image'] = $this->images->url((string) $data['id'], CategoryModel::class);

        return $data;
    }
}
