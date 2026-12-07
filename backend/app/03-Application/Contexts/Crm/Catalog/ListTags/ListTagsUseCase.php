<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListTags;

use App\Application\Contexts\Crm\Catalog\ListTags\Response\TagListResponse;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagIsActiveCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagRegionCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagScopeCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagSearchCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagShopCriteria;
use App\Application\Interfaces\Repositories\Tag\TagRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListTagsUseCase
{
    public function __construct(
        private TagRepositoryInterface $tags,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListTagsQuery $query): TagListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A tag is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Catalog->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->tags
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new TagScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new TagRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new TagShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new TagSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new TagIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return TagListResponse::fromResult($result);
    }
}
