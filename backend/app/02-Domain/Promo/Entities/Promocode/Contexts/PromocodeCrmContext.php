<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promocode\Contexts;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Events\PromocodeWasCreated;
use App\Domain\Promo\Entities\Promocode\Events\PromocodeWasDeleted;
use App\Domain\Promo\Entities\Promocode\Events\PromocodeWasUpdated;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\UsageLimit;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use DateTimeImmutable;

final readonly class PromocodeCrmContext
{
    public function __construct(
        private Promocode $promocode,
    ) {}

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
        $promocode = Promocode::create(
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
            limit: $limit,
            startedAt: $startedAt,
            expiredAt: $expiredAt,
            productIds: $productIds,
            categoryIds: $categoryIds,
            isActive: $isActive,
        );

        $promocode->recordEvent(new PromocodeWasCreated($promocode));

        return new self($promocode);
    }

    public function recode(PromocodeCode $code): self
    {
        $this->promocode->changeCode($code);

        return $this;
    }

    public function retype(PromocodeType $type, ?Percent $percent, ?Cents $amount): self
    {
        $this->promocode->changeType($type);
        $this->promocode->changePercent($percent);
        $this->promocode->changeAmount($amount);
        $this->promocode->guard();

        return $this;
    }

    public function reflag(
        Flag $canUsedWithPromotions,
        Flag $isUsedOnce,
        Flag $isPersonal,
        Flag $firstOrderOnly,
    ): self {
        $this->promocode->changeCanUsedWithPromotions($canUsedWithPromotions);
        $this->promocode->changeIsUsedOnce($isUsedOnce);
        $this->promocode->changeIsPersonal($isPersonal);
        $this->promocode->changeFirstOrderOnly($firstOrderOnly);

        return $this;
    }

    public function relimit(?Cents $minOrderAmount, ?Cents $maxDiscount, ?UsageLimit $limit): self
    {
        $this->promocode->changeMinOrderAmount($minOrderAmount);
        $this->promocode->changeMaxDiscount($maxDiscount);
        $this->promocode->changeLimit($limit);

        return $this;
    }

    public function rewindow(?DateTimeImmutable $startedAt, ?DateTimeImmutable $expiredAt): self
    {
        $this->promocode->changeStartedAt($startedAt);
        $this->promocode->changeExpiredAt($expiredAt);
        $this->promocode->guard();

        return $this;
    }

    /**
     * @param  list<ProductId>  $productIds
     */
    public function syncProducts(array $productIds): self
    {
        $this->promocode->changeProductIds($productIds);

        return $this;
    }

    /**
     * @param  list<CategoryId>  $categoryIds
     */
    public function syncCategories(array $categoryIds): self
    {
        $this->promocode->changeCategoryIds($categoryIds);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->promocode->changeIsActive($isActive);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->promocode->recordEvent(new PromocodeWasUpdated($this->promocode));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->promocode->recordEvent(new PromocodeWasDeleted($this->promocode->getId()));

        return $this;
    }

    public function getPromocode(): Promocode
    {
        return $this->promocode;
    }
}
