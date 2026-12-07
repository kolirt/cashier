<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ListFiscalConditions\Response;

use App\Application\Contexts\Crm\Fiscal\Shared\FiscalConditionResponse;
use App\Domain\Fiscal\Entities\FiscalCondition\FiscalCondition;
use App\Shared\DTOs\DtoResponse;
use App\Shared\PaginatedResult;

final readonly class FiscalConditionListResponse extends DtoResponse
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
     * @param  PaginatedResult<FiscalCondition>  $result
     */
    public static function fromResult(PaginatedResult $result): self
    {
        return new self(
            items: array_map(
                fn (FiscalCondition $condition) => FiscalConditionResponse::fromEntity($condition)->toArray(),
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
