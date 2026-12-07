<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\CreatePromocode;

final readonly class CreatePromocodeInput
{
    /**
     * @param  list<string>  $productIds
     * @param  list<string>  $categoryIds
     */
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public string $code,
        public string $type,
        public ?int $percent,
        public ?int $amount,
        public bool $canUsedWithPromotions,
        public bool $isUsedOnce,
        public bool $isPersonal,
        public bool $firstOrderOnly,
        public ?int $minOrderAmount,
        public ?int $maxDiscount,
        public ?int $limit,
        public ?string $startedAt,
        public ?string $expiredAt,
        public array $productIds,
        public array $categoryIds,
        public bool $isActive,
    ) {}
}
