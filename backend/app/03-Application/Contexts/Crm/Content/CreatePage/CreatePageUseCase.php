<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\CreatePage;

use App\Application\Contexts\Crm\Content\Shared\PageResponse;
use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Content\Entities\Page\Contexts\PageCrmContext;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Validation\ValidationException;

/**
 * Only custom pages are created from the CRM — system pages come from the
 * SystemPageRegistry via the `content:sync-pages` command.
 */
final readonly class CreatePageUseCase
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreatePageInput $input): PageResponse
    {
        $shopId = ShopId::fromString($input->shopId);
        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Content,
            PermissionAction::Create,
            scopeShopId: $shopId,
        );

        $key = PageKey::fromString($input->key);

        if (!is_null($this->pages->findByKey($shopId, $key))) {
            throw ValidationException::withMessages([
                'key' => __('content.key_taken'),
            ]);
        }

        $page = $this->transaction->execute(function () use ($shopId, $key, $input) {
            $page = PageCrmContext::create(
                shopId: $shopId,
                type: PageType::Custom,
                key: $key,
                title: TranslatableString::fromArray($input->title),
            )->getPage();

            $this->pages->save($page);

            return $page;
        });

        $this->eventDispatcher->dispatchAll([$page]);

        return PageResponse::fromEntity($page);
    }
}
