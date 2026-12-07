<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Domain\Content\Entities\Page\Page;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\PageModel;

final class EloquentPageRepository extends EloquentRepository implements PageRepositoryInterface
{
    public function find(PageId $id): ?Page
    {
        /** @var PageModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByKey(ShopId $shopId, PageKey $key): ?Page
    {
        /** @var PageModel|null $model */
        $model = $this->query()
            ->where('shop_id', $shopId->getValueAsBinary())
            ->where('key', $key->getValue())
            ->first();

        return $model?->toEntity();
    }

    public function save(Page $page): void
    {
        if ($page->isCreated()) {
            PageModel::query()->create([
                'id' => $page->getId()->getValueAsBinary(),
                'shop_id' => $page->getShopId()->getValueAsBinary(),
                'type' => $page->getType(),
                'key' => $page->getKey()->getValue(),
                'title' => $page->getTitle()->toArray(),
            ]);
        } elseif ($page->isDirty()) {
            PageModel::query()
                ->where('id', $page->getId()->getValueAsBinary())
                ->update($this->onlyDirty($page, [
                    'title' => ['title' => json_encode($page->getTitle()->toArray(), JSON_UNESCAPED_UNICODE)],
                ]));
        }

        $page->markAsPersisted();
    }

    public function delete(PageId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return PageModel::class;
    }
}
