<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promocode;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Traits\PromocodeGuards;
use App\Domain\Promo\Entities\Promocode\ValueObjects\PromocodeId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\UsageCount;
use App\Domain\Promo\ValueObjects\UsageLimit;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class Promocode extends Entity
{
    use PromocodeGuards;

    /**
     * @param  list<ProductId>  $productIds
     * @param  list<CategoryId>  $categoryIds
     */
    public function __construct(
        protected PromocodeId $id,
        protected RegionId $regionId,
        protected PromocodeCode $code,
        protected PromocodeType $type,
        protected ?Percent $percent,
        protected ?Cents $amount,
        protected Flag $canUsedWithPromotions,
        protected Flag $isUsedOnce,
        protected Flag $isPersonal,
        protected Flag $firstOrderOnly,
        protected ?Cents $minOrderAmount,
        protected ?Cents $maxDiscount,
        protected UsageCount $used,
        protected ?UsageLimit $limit,
        protected ?DateTimeImmutable $startedAt,
        protected ?DateTimeImmutable $expiredAt,
        protected array $productIds,
        protected array $categoryIds,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    /**
     * @param  list<ProductId>  $productIds
     * @param  list<CategoryId>  $categoryIds
     */
    public static function create(
        RegionId $regionId,
        PromocodeCode $code,
        PromocodeType $type,
        ?Percent $percent,
        ?Cents $amount,
        Flag $canUsedWithPromotions,
        Flag $isUsedOnce,
        Flag $isPersonal,
        Flag $firstOrderOnly,
        ?Cents $minOrderAmount,
        ?Cents $maxDiscount,
        ?UsageLimit $limit,
        ?DateTimeImmutable $startedAt,
        ?DateTimeImmutable $expiredAt,
        array $productIds,
        array $categoryIds,
        IsActive $isActive,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: PromocodeId::generate(),
            regionId: $regionId,
            code: $code,
            type: $type,
            percent: $percent,
            amount: $amount,
            canUsedWithPromotions: $canUsedWithPromotions,
            isUsedOnce: $isUsedOnce,
            isPersonal: $isPersonal,
            firstOrderOnly: $firstOrderOnly,
            minOrderAmount: $minOrderAmount,
            maxDiscount: $maxDiscount,
            used: UsageCount::fromInt(0),
            limit: $limit,
            startedAt: $startedAt,
            expiredAt: $expiredAt,
            productIds: $productIds,
            categoryIds: $categoryIds,
            isActive: $isActive,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    /**
     * The promocode is redeemable at the moment: active, inside its window,
     * and under its usage limit. Client-bound rules (single use per client,
     * personal lists, first order only) are checked at checkout where the
     * client context exists.
     */
    public function isRedeemableAt(DateTimeImmutable $moment): bool
    {
        if (!$this->isActive->getValue()) {
            return false;
        }

        if (!is_null($this->startedAt) && $moment < $this->startedAt) {
            return false;
        }

        if (!is_null($this->expiredAt) && $moment > $this->expiredAt) {
            return false;
        }

        if (!is_null($this->limit) && $this->used->getValue() >= $this->limit->getValue()) {
            return false;
        }

        return true;
    }

    protected function changeable(): array
    {
        return [
            'code', 'type', 'percent', 'amount', 'canUsedWithPromotions', 'isUsedOnce',
            'isPersonal', 'firstOrderOnly', 'minOrderAmount', 'maxDiscount', 'used',
            'limit', 'startedAt', 'expiredAt', 'productIds', 'categoryIds', 'isActive',
        ];
    }
}
