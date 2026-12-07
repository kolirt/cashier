<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Repositories\PageAddition\PageAdditionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Domain\Content\Entities\Page\Contexts\PageCrmContext;
use App\Domain\Content\Entities\PageAddition\Contexts\PageAdditionCrmContext;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\SystemPages\SystemPageRegistry;
use App\Domain\Content\ValueObjects\Label;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\Content\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Console\Command;

/**
 * Syncs the in-code SystemPageRegistry into every shop (or a single shop via
 * `--shop`): missing system pages and blocks are created, existing
 * pages/blocks/data are never overwritten (idempotent, like crm:sync-permissions).
 */
final class SyncContentPagesCommand extends Command
{
    protected $signature = 'content:sync-pages {--shop=}';

    protected $description = 'Sync the in-code system content pages (SystemPageRegistry) into shops';

    public function __construct(
        private readonly ShopRepositoryInterface $shops,
        private readonly PageRepositoryInterface $pages,
        private readonly PageAdditionRepositoryInterface $pageAdditions,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $shopOption = $this->option('shop');

        $shops = is_null($shopOption)
            ? $this->allShops()
            : $this->oneShop((string) $shopOption);

        if ($shops === []) {
            $this->error('No matching shop(s) found.');

            return self::FAILURE;
        }

        $pagesCreated = 0;
        $additionsCreated = 0;

        foreach ($shops as $shop) {
            foreach (SystemPageRegistry::all() as $definition) {
                $key = PageKey::fromString($definition->key);
                $page = $this->pages->findByKey($shop->getId(), $key);

                if (is_null($page)) {
                    $page = PageCrmContext::create(
                        shopId: $shop->getId(),
                        type: PageType::System,
                        key: $key,
                        title: TranslatableString::fromArray($definition->title),
                    )->getPage();

                    $this->pages->save($page);
                    $pagesCreated++;
                }

                $existingKeys = array_map(
                    fn ($addition) => $addition->getKey()->getValue(),
                    $this->pageAdditions->listByPage($page->getId()),
                );

                foreach ($definition->additions as $additionDefinition) {
                    if (in_array($additionDefinition->key, $existingKeys, true)) {
                        continue;
                    }

                    $addition = PageAdditionCrmContext::create(
                        pageId: $page->getId(),
                        key: PageKey::fromString($additionDefinition->key),
                        title: Label::fromString($additionDefinition->title),
                        description: Label::fromOptionalString($additionDefinition->description),
                        objectStructure: $additionDefinition->objectStructure,
                        objectData: $additionDefinition->objectData,
                        arrayItemTitle: Label::fromOptionalString($additionDefinition->arrayItemTitle),
                        arrayStructure: $additionDefinition->arrayStructure,
                        arrayData: $additionDefinition->arrayData,
                        sortOrder: SortOrder::fromInt($additionDefinition->sortOrder),
                    )->getAddition();

                    $this->pageAdditions->save($addition);
                    $additionsCreated++;
                }
            }
        }

        $this->info(sprintf(
            'Content pages synced. shops=%d pages_created=%d additions_created=%d',
            count($shops),
            $pagesCreated,
            $additionsCreated,
        ));

        return self::SUCCESS;
    }

    /**
     * @return list<Shop>
     */
    private function allShops(): array
    {
        $shops = [];
        $page = 1;
        $perPage = 100;

        do {
            $result = $this->shops->paginate($page, $perPage);
            $shops = [...$shops, ...$result->items];
            $page++;
        } while (count($shops) < $result->total);

        return $shops;
    }

    /**
     * @return list<Shop>
     */
    private function oneShop(string $shopId): array
    {
        $shop = $this->shops->find(ShopId::fromString($shopId));

        return is_null($shop) ? [] : [$shop];
    }
}
