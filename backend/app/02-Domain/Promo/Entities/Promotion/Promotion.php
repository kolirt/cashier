<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promotion;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Promo\Entities\Promotion\Traits\PromotionGuards;
use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Domain\Promo\ValueObjects\GroupKey;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\NthNumber;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromotionSchedule;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

/**
 * The unified promotion mechanic: "every Nth item gets X% off", optionally
 * limited to categories (empty list = whole cart), optionally bound to a
 * weekly happy-hours schedule, optionally grouped with other promotions into
 * a single competing discount candidate.
 */
final class Promotion extends Entity
{
    use PromotionGuards;

    /**
     * @param  list<CategoryId>  $categoryIds
     */
    public function __construct(
        protected PromotionId $id,
        protected RegionId $regionId,
        protected TranslatableString $name,
        protected NthNumber $nth,
        protected Percent $percent,
        protected array $categoryIds,
        protected ?PromotionSchedule $schedule,
        protected ?GroupKey $groupKey,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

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
        $date = new DateTimeImmutable;

        $entity = new self(
            id: PromotionId::generate(),
            regionId: $regionId,
            name: $name,
            nth: $nth,
            percent: $percent,
            categoryIds: $categoryIds,
            schedule: $schedule,
            groupKey: $groupKey,
            isActive: $isActive,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    /**
     * The promotion applies at the moment when it is active and its schedule
     * (when present) covers the moment.
     */
    public function isApplicableAt(DateTimeImmutable $moment): bool
    {
        if (!$this->isActive->getValue()) {
            return false;
        }

        return is_null($this->schedule) || $this->schedule->isActiveAt($moment);
    }

    protected function changeable(): array
    {
        return ['name', 'nth', 'percent', 'categoryIds', 'schedule', 'groupKey', 'isActive'];
    }
}
