<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\Shared;

use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Shared\DTOs\DtoResponse;

final readonly class PromocodeResponse extends DtoResponse
{
    /**
     * @param  list<string>  $productIds
     * @param  list<string>  $categoryIds
     */
    public function __construct(
        public string $id,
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
        public int $used,
        public ?int $limit,
        public ?string $startedAt,
        public ?string $expiredAt,
        public array $productIds,
        public array $categoryIds,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Promocode $promocode): self
    {
        return new self(
            id: $promocode->getId()->getValueAsString(),
            regionId: $promocode->getRegionId()->getValueAsString(),
            code: $promocode->getCode()->getValue(),
            type: $promocode->getType()->getValue(),
            percent: $promocode->getPercent()?->getValue(),
            amount: $promocode->getAmount()?->getValue(),
            canUsedWithPromotions: $promocode->getCanUsedWithPromotions()->getValue(),
            isUsedOnce: $promocode->getIsUsedOnce()->getValue(),
            isPersonal: $promocode->getIsPersonal()->getValue(),
            firstOrderOnly: $promocode->getFirstOrderOnly()->getValue(),
            minOrderAmount: $promocode->getMinOrderAmount()?->getValue(),
            maxDiscount: $promocode->getMaxDiscount()?->getValue(),
            used: $promocode->getUsed()->getValue(),
            limit: $promocode->getLimit()?->getValue(),
            startedAt: $promocode->getStartedAt()?->format('c'),
            expiredAt: $promocode->getExpiredAt()?->format('c'),
            productIds: array_map(
                fn ($productId) => $productId->getValueAsString(),
                $promocode->getProductIds(),
            ),
            categoryIds: array_map(
                fn ($categoryId) => $categoryId->getValueAsString(),
                $promocode->getCategoryIds(),
            ),
            isActive: $promocode->getIsActive()->getValue(),
            createdAt: $promocode->getCreatedAt()->format('c'),
            updatedAt: $promocode->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'code' => $this->code,
            'type' => $this->type,
            'percent' => $this->percent,
            'amount' => $this->amount,
            'can_used_with_promotions' => $this->canUsedWithPromotions,
            'is_used_once' => $this->isUsedOnce,
            'is_personal' => $this->isPersonal,
            'first_order_only' => $this->firstOrderOnly,
            'min_order_amount' => $this->minOrderAmount,
            'max_discount' => $this->maxDiscount,
            'used' => $this->used,
            'limit' => $this->limit,
            'started_at' => $this->startedAt,
            'expired_at' => $this->expiredAt,
            'product_ids' => $this->productIds,
            'category_ids' => $this->categoryIds,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
