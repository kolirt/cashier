<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListCities\Response;

use App\Application\Contexts\Crm\ShopManagement\Shared\CityResponse;
use App\Domain\ShopManagement\Entities\City\City;
use App\Shared\DTOs\DtoResponse;
use App\Shared\PaginatedResult;

final readonly class CityListResponse extends DtoResponse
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
     * @param  PaginatedResult<City>  $result
     */
    public static function fromResult(PaginatedResult $result): self
    {
        return new self(
            items: array_map(
                fn (City $city) => CityResponse::fromEntity($city)->toArray(),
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
