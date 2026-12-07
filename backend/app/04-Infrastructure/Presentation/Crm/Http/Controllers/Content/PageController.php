<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Content;

use App\Application\Contexts\Crm\Content\CreatePage\CreatePageUseCase;
use App\Application\Contexts\Crm\Content\DeletePage\DeletePageInput;
use App\Application\Contexts\Crm\Content\DeletePage\DeletePageUseCase;
use App\Application\Contexts\Crm\Content\GetPage\GetPageInput;
use App\Application\Contexts\Crm\Content\GetPage\GetPageUseCase;
use App\Application\Contexts\Crm\Content\ListPages\ListPagesUseCase;
use App\Application\Contexts\Crm\Content\UpdatePage\UpdatePageUseCase;
use App\Application\Contexts\Crm\Content\UploadPageFile\UploadPageFileInput;
use App\Application\Contexts\Crm\Content\UploadPageFile\UploadPageFileUseCase;
use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use App\Infrastructure\Persistence\Eloquent\Models\PageAdditionModel;
use App\Infrastructure\Presentation\Crm\Http\Requests\Content\ListPagesRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Content\StorePageRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Content\UpdatePageRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Content\UploadPageFileRequest;
use App\Infrastructure\Services\FileUrlBuilder;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class PageController
{
    public function __construct(
        private FileUrlBuilder $urls,
    ) {}

    public function index(
        ListPagesRequest $request,
        ListPagesUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $page,
        GetPageUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetPageInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $page,
        ));

        return api()
            ->success()
            ->setData($this->withFiles($response->toArray()))
            ->render();
    }

    public function store(
        StorePageRequest $request,
        CreatePageUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdatePageRequest $request,
        string $page,
        UpdatePageUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($this->withFiles($response->toArray()))
            ->render();
    }

    public function destroy(
        Request $request,
        string $page,
        DeletePageUseCase $useCase,
    ) {
        $useCase->execute(new DeletePageInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $page,
        ));

        return api()
            ->success()
            ->setDescription('Page deleted')
            ->render();
    }

    public function uploadFile(
        UploadPageFileRequest $request,
        string $page,
        string $addition,
        UploadPageFileUseCase $useCase,
    ) {
        $response = $useCase->execute(new UploadPageFileInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            pageId: $page,
            additionId: $addition,
            file: $request->file('file'),
        ));

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withFiles(array $data): array
    {
        $data['additions'] = array_map(function (array $addition) {
            $addition['files'] = FileModel::query()
                ->where('fileable_id', Ulid::fromString((string) $addition['id'])->getValueAsBinary())
                ->where('fileable_type', PageAdditionModel::class)
                ->get()
                ->map(fn (FileModel $file) => [
                    'uuid' => $file->uuid,
                    'url' => $this->urls->url($file),
                ])
                ->all();

            return $addition;
        }, $data['additions']);

        return $data;
    }
}
