<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListDeliveryMethods\Response;

use App\Application\Contexts\Crm\ShopManagement\Shared\DeliveryMethodResponse;
use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Shared\DTOs\DtoResponse;
use App\Shared\PaginatedResult;

final readonly class DeliveryMethodListResponse extends DtoResponse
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
     * @param  PaginatedResult<DeliveryMethod>  $result
     */
    public static function fromResult(PaginatedResult $result): self
    {
        return new self(
            items: array_map(
                fn (DeliveryMethod $deliveryMethod) => DeliveryMethodResponse::fromEntity($deliveryMethod)->toArray(),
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
