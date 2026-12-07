<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ListFiscalConditions;

use App\Shared\DTOs\DtoQuery;

final readonly class ListFiscalConditionsQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $shopId,
    ) {}

    public static function fromArray(array $data): static
    {
        $shopId = $data['shop_id'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            shopId: is_null($shopId) || $shopId === '' ? null : (string) $shopId,
        );
    }
}
