<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\Shared;

use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Shared\DTOs\DtoResponse;

final readonly class PromotionResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     * @param  list<string>  $categoryIds
     * @param  array<int, list<array{from: string, to: string}>>|null  $schedule
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public array $name,
        public int $nth,
        public int $percent,
        public array $categoryIds,
        public ?array $schedule,
        public ?string $groupKey,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Promotion $promotion): self
    {
        return new self(
            id: $promotion->getId()->getValueAsString(),
            regionId: $promotion->getRegionId()->getValueAsString(),
            name: $promotion->getName()->toArray(),
            nth: $promotion->getNth()->getValue(),
            percent: $promotion->getPercent()->getValue(),
            categoryIds: array_map(
                fn ($categoryId) => $categoryId->getValueAsString(),
                $promotion->getCategoryIds(),
            ),
            schedule: $promotion->getSchedule()?->toArray(),
            groupKey: $promotion->getGroupKey()?->getValue(),
            isActive: $promotion->getIsActive()->getValue(),
            createdAt: $promotion->getCreatedAt()->format('c'),
            updatedAt: $promotion->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'name' => (object) $this->name,
            'nth' => $this->nth,
            'percent' => $this->percent,
            'category_ids' => $this->categoryIds,
            'schedule' => is_null($this->schedule) ? null : (object) $this->schedule,
            'group_key' => $this->groupKey,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
