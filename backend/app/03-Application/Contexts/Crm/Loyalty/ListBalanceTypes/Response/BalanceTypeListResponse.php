<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\ListBalanceTypes\Response;

use App\Application\Contexts\Crm\Loyalty\Shared\BalanceTypeResponse;
use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Shared\DTOs\DtoResponse;
use App\Shared\PaginatedResult;

final readonly class BalanceTypeListResponse extends DtoResponse
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
        public int $lastPage,
    ) {}

    /**
     * @param  PaginatedResult<BalanceType>  $result
     */
    public static function fromResult(PaginatedResult $result): self
    {
        return new self(
            items: array_map(
                fn (BalanceType $balanceType) => BalanceTypeResponse::fromEntity($balanceType)->toArray(),
                $result->items,
            ),
            total: $result->total,
            page: $result->page,
            perPage: $result->perPage,
            lastPage: $result->lastPage(),
        );
    }

    public function toArray(): array
    {
        return [
            'items' => $this->items,
            'meta' => [
                'total' => $this->total,
                'page' => $this->page,
                'perPage' => $this->perPage,
                'lastPage' => $this->lastPage,
            ],
        ];
    }
}
