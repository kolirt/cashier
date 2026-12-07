<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;

final class EloquentShopRepository extends EloquentRepository implements ShopRepositoryInterface
{
    public function find(ShopId $id): ?Shop
    {
        /** @var ShopModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByDomain(ShopDomain $domain): ?Shop
    {
        /** @var ShopModel|null $model */
        $model = $this->query()->where('domain', $domain->getValue())->first();

        return $model?->toEntity();
    }

    public function existsByDomain(ShopDomain $domain, ?ShopId $exceptId = null): bool
    {
        return ShopModel::query()
            ->where('domain', $domain->getValue())
            ->when(
                !is_null($exceptId),
                fn ($query) => $query->where('id', '!=', $exceptId->getValueAsBinary()),
            )
            ->exists();
    }

    public function save(Shop $shop): void
    {
        if ($shop->isCreated()) {
            ShopModel::query()->create([
                'id' => $shop->getId()->getValueAsBinary(),
                'name' => $shop->getName()->getValue(),
                'type' => $shop->getType()->getValue(),
                'domain' => $shop->getDomain()?->getValue(),
                'languages' => $shop->getLanguages()->toArray(),
                'auth_methods' => $shop->getAuthMethods()->toArray(),
                'smtp_config' => $shop->getSmtpConfig()?->toArray(),
                'is_active' => $shop->getIsActive()->getValue(),
            ]);
        } elseif ($shop->isDirty()) {
            // Updates go through a hydrated model instance so attribute casts
            // run: the query builder's array `update()` bypasses casts and
            // would write the `smtp_config` plaintext to the column.
            /** @var ShopModel $model */
            $model = ShopModel::query()
                ->whereKey($shop->getId()->getValueAsBinary())
                ->firstOrFail();

            if ($shop->isPropertyDirty('name')) {
                $model->name = $shop->getName()->getValue();
            }

            if ($shop->isPropertyDirty('type')) {
                $model->type = $shop->getType()->getValue();
            }

            if ($shop->isPropertyDirty('domain')) {
                $model->domain = $shop->getDomain()?->getValue();
            }

            if ($shop->isPropertyDirty('languages')) {
                $model->languages = $shop->getLanguages()->toArray();
            }

            if ($shop->isPropertyDirty('authMethods')) {
                $model->auth_methods = $shop->getAuthMethods()->toArray();
            }

            if ($shop->isPropertyDirty('smtpConfig')) {
                $model->smtp_config = $shop->getSmtpConfig()?->toArray();
            }

            if ($shop->isPropertyDirty('isActive')) {
                $model->is_active = $shop->getIsActive()->getValue();
            }

            $model->save();
        }

        $shop->markAsPersisted();
    }

    public function delete(ShopId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return ShopModel::class;
    }
}
