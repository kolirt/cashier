<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListProductVariations;

use App\Shared\DTOs\DtoQuery;

final readonly class ListProductVariationsQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $productId,
        public ?string $regionId,
        public ?string $shopId,
        public ?bool $isActive,
    ) {}

    public static function fromArray(array $data): static
    {
        $productId = $data['product_id'] ?? null;
        $regionId = $data['region_id'] ?? null;
        $shopId = $data['shop_id'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            productId: is_null($productId) || $productId === '' ? null : (string) $productId,
            regionId: is_null($regionId) || $regionId === '' ? null : (string) $regionId,
            shopId: is_null($shopId) || $shopId === '' ? null : (string) $shopId,
            isActive: self::parseOptionalBool($data, 'is_active'),
        );
    }
}
