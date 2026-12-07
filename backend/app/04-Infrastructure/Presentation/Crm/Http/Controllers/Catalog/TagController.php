<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateTag\CreateTagUseCase;
use App\Application\Contexts\Crm\Catalog\DeleteTag\DeleteTagInput;
use App\Application\Contexts\Crm\Catalog\DeleteTag\DeleteTagUseCase;
use App\Application\Contexts\Crm\Catalog\GetTag\GetTagInput;
use App\Application\Contexts\Crm\Catalog\GetTag\GetTagUseCase;
use App\Application\Contexts\Crm\Catalog\ListTags\ListTagsUseCase;
use App\Application\Contexts\Crm\Catalog\ToggleTagActive\ToggleTagActiveInput;
use App\Application\Contexts\Crm\Catalog\ToggleTagActive\ToggleTagActiveUseCase;
use App\Application\Contexts\Crm\Catalog\UpdateTag\UpdateTagUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\ListTagsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\StoreTagRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Catalog\UpdateTagRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class TagController
{
    public function index(
        ListTagsRequest $request,
        ListTagsUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $tag,
        GetTagUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetTagInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $tag,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreTagRequest $request,
        CreateTagUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateTagRequest $request,
        string $tag,
        UpdateTagUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $tag,
        DeleteTagUseCase $useCase,
    ) {
        $useCase->execute(new DeleteTagInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $tag,
        ));

        return api()
            ->success()
            ->setDescription('Tag deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $tag,
        ToggleTagActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleTagActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $tag,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
