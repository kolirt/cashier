<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListKitchens\Response;

use App\Application\Contexts\Crm\ShopManagement\Shared\KitchenResponse;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Shared\DTOs\DtoResponse;
use App\Shared\PaginatedResult;

final readonly class KitchenListResponse extends DtoResponse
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
     * @param  PaginatedResult<Kitchen>  $result
     */
    public static function fromResult(PaginatedResult $result): self
    {
        return new self(
            items: array_map(
                fn (Kitchen $kitchen) => KitchenResponse::fromEntity($kitchen)->toArray(),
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
