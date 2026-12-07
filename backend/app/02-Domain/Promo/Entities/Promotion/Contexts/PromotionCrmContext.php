<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promotion\Contexts;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Promo\Entities\Promotion\Events\PromotionWasCreated;
use App\Domain\Promo\Entities\Promotion\Events\PromotionWasDeleted;
use App\Domain\Promo\Entities\Promotion\Events\PromotionWasUpdated;
use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Domain\Promo\ValueObjects\GroupKey;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\NthNumber;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromotionSchedule;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

final readonly class PromotionCrmContext
{
    public function __construct(
        private Promotion $promotion,
    ) {}

    /**
     * @param  list<CategoryId>  $categoryIds
     */
    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        NthNumber $nth,
        Percent $percent,
        array $categoryIds,
        ?PromotionSchedule $schedule,
        ?GroupKey $groupKey,
        IsActive $isActive,
    ): self {
        $promotion = Promotion::create(
            regionId: $regionId,
            name: $name,
            nth: $nth,
            percent: $percent,
            categoryIds: $categoryIds,
            schedule: $schedule,
            groupKey: $groupKey,
            isActive: $isActive,
        );

        $promotion->recordEvent(new PromotionWasCreated($promotion));

        return new self($promotion);
    }

    public function rename(TranslatableString $name): self
    {
        $this->promotion->changeName($name);
        $this->promotion->guard();

        return $this;
    }

    public function reconfigure(NthNumber $nth, Percent $percent): self
    {
        $this->promotion->changeNth($nth);
        $this->promotion->changePercent($percent);

        return $this;
    }

    /**
     * @param  list<CategoryId>  $categoryIds
     */
    public function recategorize(array $categoryIds): self
    {
        $this->promotion->changeCategoryIds($categoryIds);

        return $this;
    }

    public function reschedule(?PromotionSchedule $schedule): self
    {
        $this->promotion->changeSchedule($schedule);

        return $this;
    }

    public function regroup(?GroupKey $groupKey): self
    {
        $this->promotion->changeGroupKey($groupKey);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->promotion->changeIsActive($isActive);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->promotion->recordEvent(new PromotionWasUpdated($this->promotion));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->promotion->recordEvent(new PromotionWasDeleted($this->promotion->getId()));

        return $this;
    }

    public function getPromotion(): Promotion
    {
        return $this->promotion;
    }
}
