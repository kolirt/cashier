<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetTag;

use App\Application\Contexts\Crm\Catalog\Shared\TagResponse;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Tag\TagRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetTagUseCase
{
    public function __construct(
        private TagRepositoryInterface $tags,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetTagInput $input): TagResponse
    {
        $tag = $this->tags->find(TagId::fromString($input->id));

        if (is_null($tag)) {
            throw EntityNotFoundException::create('Tag', $input->id);
        }

        $region = $this->regions->find($tag->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $tag->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return TagResponse::fromEntity($tag);
    }
}
