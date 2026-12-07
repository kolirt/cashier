<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\ListClientTransactions\Response;

use App\Domain\Loyalty\Entities\ClientTransaction\ClientTransaction;
use App\Shared\DTOs\DtoResponse;
use App\Shared\PaginatedResult;

final readonly class ClientTransactionListResponse extends DtoResponse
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
     * @param  PaginatedResult<ClientTransaction>  $result
     */
    public static function fromResult(PaginatedResult $result): self
    {
        return new self(
            items: array_map(
                fn (ClientTransaction $transaction) => [
                    'id' => $transaction->getId()->getValueAsString(),
                    'type' => $transaction->getType()->getValue(),
                    'amount' => $transaction->getAmount()->getValue(),
                    'balance_after' => $transaction->getBalanceAfter()->getValue(),
                    'order_id' => $transaction->getOrderId()?->getValueAsString(),
                    'source' => $transaction->getSource()?->getValue(),
                    'note' => $transaction->getNote()?->getValue(),
                    'createdAt' => $transaction->getCreatedAt()->format('c'),
                ],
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
