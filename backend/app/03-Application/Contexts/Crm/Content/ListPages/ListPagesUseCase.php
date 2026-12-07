<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\ListPages;

use App\Application\Contexts\Crm\Content\ListPages\Response\PageListResponse;
use App\Application\Interfaces\Repositories\Page\Criteria\PageScopeCriteria;
use App\Application\Interfaces\Repositories\Page\Criteria\PageSearchCriteria;
use App\Application\Interfaces\Repositories\Page\Criteria\PageShopCriteria;
use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListPagesUseCase
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListPagesQuery $query): PageListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // Pages are per-shop only — a `null` shop list means unrestricted
        // (admin or an `all` grant); an empty list means no accessible shop.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Content,
            PermissionAction::View,
        );

        if (!is_null($allowedShops) && $allowedShops === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Content->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->pages
            ->withWhenCriteria(
                !is_null($allowedShops),
                fn () => new PageScopeCriteria($allowedShops ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new PageShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new PageSearchCriteria((string) $query->search),
            )
            ->paginate($query->page, $query->perPage);

        return PageListResponse::fromResult($result);
    }
}
