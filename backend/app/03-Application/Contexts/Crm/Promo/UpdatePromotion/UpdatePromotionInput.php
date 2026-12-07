<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\UpdatePromotion;

final readonly class UpdatePromotionInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     * @param  list<string>  $categoryIds
     * @param  array<int|string, list<array{from: string, to: string}>>|null  $schedule
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public array $name,
        public int $nth,
        public int $percent,
        public array $categoryIds,
        public ?array $schedule,
        public ?string $groupKey,
    ) {}
}
