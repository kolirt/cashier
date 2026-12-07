<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ListDiscounts;

use App\Shared\DTOs\DtoQuery;

final readonly class ListDiscountsQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $regionId,
        public ?bool $isActive,
        public ?string $shopId,
        public ?string $productVariationId,
    ) {}

    public static function fromArray(array $data): static
    {
        $regionId = $data['region_id'] ?? null;
        $shopId = $data['shop_id'] ?? null;
        $productVariationId = $data['product_variation_id'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            regionId: is_null($regionId) || $regionId === '' ? null : (string) $regionId,
            isActive: self::parseOptionalBool($data, 'is_active'),
            shopId: is_null($shopId) || $shopId === '' ? null : (string) $shopId,
            productVariationId: is_null($productVariationId) || $productVariationId === '' ? null : (string) $productVariationId,
        );
    }
}
