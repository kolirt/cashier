<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\GetPage;

use App\Application\Contexts\Crm\Content\Shared\PageAdditionResponse;
use App\Application\Contexts\Crm\Content\Shared\PageResponse;
use App\Application\Contexts\Crm\Content\Shared\PageWithAdditionsResponse;
use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Repositories\PageAddition\PageAdditionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetPageUseCase
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private PageAdditionRepositoryInterface $pageAdditions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetPageInput $input): PageWithAdditionsResponse
    {
        $page = $this->pages->find(PageId::fromString($input->id));

        if (is_null($page)) {
            throw EntityNotFoundException::create('Page', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Content,
            PermissionAction::View,
            scopeShopId: $page->getShopId(),
        );

        $additions = $this->pageAdditions->listByPage($page->getId());

        return new PageWithAdditionsResponse(
            page: PageResponse::fromEntity($page),
            additions: array_map(
                fn (PageAddition $addition) => PageAdditionResponse::fromEntity($addition),
                $additions,
            ),
        );
    }
}
