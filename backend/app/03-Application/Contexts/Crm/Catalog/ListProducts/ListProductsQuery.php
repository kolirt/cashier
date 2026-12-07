<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListProducts;

use App\Shared\DTOs\DtoQuery;

final readonly class ListProductsQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $search,
        public ?string $regionId,
        public ?bool $isActive,
        public ?string $shopId,
        public ?string $categoryId,
    ) {}

    public static function fromArray(array $data): static
    {
        $search = $data['search'] ?? null;
        $regionId = $data['region_id'] ?? null;
        $shopId = $data['shop_id'] ?? null;
        $categoryId = $data['category_id'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            search: is_null($search) || $search === '' ? null : (string) $search,
            regionId: is_null($regionId) || $regionId === '' ? null : (string) $regionId,
            isActive: self::parseOptionalBool($data, 'is_active'),
            shopId: is_null($shopId) || $shopId === '' ? null : (string) $shopId,
            categoryId: is_null($categoryId) || $categoryId === '' ? null : (string) $categoryId,
        );
    }
}
