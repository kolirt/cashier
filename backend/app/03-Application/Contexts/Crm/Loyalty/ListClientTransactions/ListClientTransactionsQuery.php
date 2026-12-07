<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\ListClientTransactions;

use App\Shared\DTOs\DtoQuery;

final readonly class ListClientTransactionsQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public string $clientId,
        public int $page,
        public int $perPage,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            actingUserId: (string) $data['actingUserId'],
            clientId: (string) $data['clientId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
        );
    }
}
