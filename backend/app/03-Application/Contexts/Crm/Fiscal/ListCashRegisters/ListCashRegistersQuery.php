<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ListCashRegisters;

use App\Shared\DTOs\DtoQuery;

final readonly class ListCashRegistersQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $search,
        public ?bool $isActive,
    ) {}

    public static function fromArray(array $data): static
    {
        $search = $data['search'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            search: is_null($search) || $search === '' ? null : (string) $search,
            isActive: self::parseOptionalBool($data, 'is_active'),
        );
    }
}
