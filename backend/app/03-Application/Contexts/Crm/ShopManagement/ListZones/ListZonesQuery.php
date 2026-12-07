<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListZones;

use App\Shared\DTOs\DtoQuery;

final readonly class ListZonesQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $search,
        public ?string $kitchenId,
        public ?bool $isActive,
        public ?string $shopId,
    ) {}

    public static function fromArray(array $data): static
    {
        $search = $data['search'] ?? null;
        $kitchenId = $data['kitchen_id'] ?? null;
        $shopId = $data['shop_id'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            search: is_null($search) || $search === '' ? null : (string) $search,
            kitchenId: is_null($kitchenId) || $kitchenId === '' ? null : (string) $kitchenId,
            isActive: self::parseOptionalBool($data, 'is_active'),
            shopId: is_null($shopId) || $shopId === '' ? null : (string) $shopId,
        );
    }
}
