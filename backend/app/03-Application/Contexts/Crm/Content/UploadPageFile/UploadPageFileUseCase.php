<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\UploadPageFile;

use App\Application\Contexts\Crm\Content\Shared\PageFileResponse;
use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Repositories\PageAddition\PageAdditionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\ValueObjects\PageAdditionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Infrastructure\Persistence\Eloquent\Models\PageAdditionModel;
use App\Infrastructure\Services\FileService;
use App\Infrastructure\Services\FileUrlBuilder;
use App\Shared\Exceptions\EntityNotFoundException;

/**
 * Files have no domain entity in this system (see FileModel) — storing an
 * upload for a block is a pure infrastructure operation, so this use case
 * calls FileService directly rather than through a repository abstraction.
 */
final readonly class UploadPageFileUseCase
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private PageAdditionRepositoryInterface $pageAdditions,
        private PermissionCheckerInterface $permissions,
        private FileService $files,
        private FileUrlBuilder $urls,
    ) {}

    public function execute(UploadPageFileInput $input): PageFileResponse
    {
        $pageId = PageId::fromString($input->pageId);
        $page = $this->pages->find($pageId);

        if (is_null($page)) {
            throw EntityNotFoundException::create('Page', $input->pageId);
        }

        $additionId = PageAdditionId::fromString($input->additionId);
        $addition = $this->pageAdditions->find($additionId);

        if (is_null($addition) || !$addition->getPageId()->equals($pageId)) {
            throw EntityNotFoundException::create('PageAddition', $input->additionId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Content,
            PermissionAction::Update,
            scopeShopId: $page->getShopId(),
        );

        $file = $this->files->store(
            $input->file,
            $additionId->getValueAsBinary(),
            PageAdditionModel::class,
            index: null,
            deleteExisting: false,
        );

        return new PageFileResponse(
            uuid: $file->uuid,
            url: $this->urls->url($file),
        );
    }
}
