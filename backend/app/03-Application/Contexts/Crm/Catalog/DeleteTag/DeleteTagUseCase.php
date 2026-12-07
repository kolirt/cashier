<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteTag;

use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Tag\TagRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Tag\Contexts\TagCrmContext;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteTagUseCase
{
    public function __construct(
        private TagRepositoryInterface $tags,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteTagInput $input): void
    {
        $tagId = TagId::fromString($input->id);

        $tag = $this->tags->find($tagId);

        if (is_null($tag)) {
            throw EntityNotFoundException::create('Tag', $input->id);
        }

        $region = $this->regions->find($tag->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $tag->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $tag = $this->transaction->execute(function () use ($input, $tagId) {
            $tag = $this->tags->lockForUpdate()->find($tagId);

            if (is_null($tag)) {
                throw EntityNotFoundException::create('Tag', $input->id);
            }

            $this->tags->delete($tagId);

            return $tag;
        });

        (new TagCrmContext($tag))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$tag]);
    }
}
