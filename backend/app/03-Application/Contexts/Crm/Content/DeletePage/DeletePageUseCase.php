<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\DeletePage;

use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Repositories\PageAddition\PageAdditionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Content\Entities\Page\Contexts\PageCrmContext;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use App\Infrastructure\Persistence\Eloquent\Models\PageAdditionModel;
use App\Shared\Exceptions\EntityNotFoundException;

/**
 * Files have no domain entity in this system (they live behind a polymorphic,
 * infrastructure-only table — see FileModel), so their cleanup is handled
 * directly against the Eloquent model here rather than through a repository
 * abstraction, mirroring how the rest of the codebase treats file storage.
 */
final readonly class DeletePageUseCase
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private PageAdditionRepositoryInterface $pageAdditions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeletePageInput $input): void
    {
        $pageId = PageId::fromString($input->id);
        $page = $this->pages->find($pageId);

        if (is_null($page)) {
            throw EntityNotFoundException::create('Page', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Content,
            PermissionAction::Delete,
            scopeShopId: $page->getShopId(),
        );

        (new PageCrmContext($page))->ensureDeletable();

        $page = $this->transaction->execute(function () use ($input, $pageId) {
            $page = $this->pages->lockForUpdate()->find($pageId);

            if (is_null($page)) {
                throw EntityNotFoundException::create('Page', $input->id);
            }

            (new PageCrmContext($page))->ensureDeletable();

            foreach ($this->pageAdditions->listByPage($pageId) as $addition) {
                FileModel::query()
                    ->where('fileable_id', $addition->getId()->getValueAsBinary())
                    ->where('fileable_type', PageAdditionModel::class)
                    ->get()
                    ->each
                    ->delete();
            }

            $this->pages->delete($pageId);

            return $page;
        });

        (new PageCrmContext($page))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$page]);
    }
}
