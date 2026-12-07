<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Orders\ListOrders;

use App\Shared\DTOs\DtoQuery;

final readonly class ListOrdersQuery extends DtoQuery
{
    public function __construct(
        public string $actingUserId,
        public int $page,
        public int $perPage,
        public ?string $shopId,
        public ?string $status,
        public ?string $paymentStatus,
        public ?string $search,
    ) {}

    public static function fromArray(array $data): static
    {
        $shopId = $data['shop_id'] ?? null;
        $status = $data['status'] ?? null;
        $paymentStatus = $data['payment_status'] ?? null;
        $search = $data['search'] ?? null;

        return new self(
            actingUserId: (string) $data['actingUserId'],
            page: self::parsePage($data),
            perPage: self::parsePerPage($data),
            shopId: is_null($shopId) || $shopId === '' ? null : (string) $shopId,
            status: is_null($status) || $status === '' ? null : (string) $status,
            paymentStatus: is_null($paymentStatus) || $paymentStatus === '' ? null : (string) $paymentStatus,
            search: is_null($search) || $search === '' ? null : (string) $search,
        );
    }
}
