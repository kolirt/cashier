<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\ListCrmUsers\Response;

use App\Application\Contexts\Crm\UserManagement\Shared\CrmUserResponse;
use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Shared\DTOs\DtoResponse;
use App\Shared\PaginatedResult;

final readonly class CrmUserListResponse extends DtoResponse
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
     * @param  PaginatedResult<CrmUser>  $result
     */
    public static function fromResult(PaginatedResult $result): self
    {
        return new self(
            items: array_map(
                fn (CrmUser $user) => CrmUserResponse::fromEntity($user)->toArray(),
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
