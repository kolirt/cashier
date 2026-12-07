<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListRegions;

use App\Shared\DTOs\DtoQuery;

final readonly class ListRegionsQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $search,
        public ?string $shopId,
        public ?bool $isActive,
    ) {}

    public static function fromArray(array $data): static
    {
        $search = $data['search'] ?? null;
        $shopId = $data['shop_id'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            search: is_null($search) || $search === '' ? null : (string) $search,
            shopId: is_null($shopId) || $shopId === '' ? null : (string) $shopId,
            isActive: self::parseOptionalBool($data, 'is_active'),
        );
    }
}
