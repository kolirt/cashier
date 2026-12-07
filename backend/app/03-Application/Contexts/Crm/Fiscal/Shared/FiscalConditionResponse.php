<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\Shared;

use App\Domain\Fiscal\Entities\FiscalCondition\FiscalCondition;
use App\Shared\DTOs\DtoResponse;

final readonly class FiscalConditionResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $shopId,
        public string $paymentType,
        public string $frontpadStatus,
        public bool $onlyIfNeedClient,
        public string $cashRegisterId,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(FiscalCondition $condition): self
    {
        return new self(
            id: $condition->getId()->getValueAsString(),
            shopId: $condition->getShopId()->getValueAsString(),
            paymentType: $condition->getPaymentType(),
            frontpadStatus: $condition->getFrontpadStatus(),
            onlyIfNeedClient: $condition->getOnlyIfNeedClient(),
            cashRegisterId: $condition->getCashRegisterId()->getValueAsString(),
            createdAt: $condition->getCreatedAt()->format('c'),
            updatedAt: $condition->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shopId,
            'payment_type' => $this->paymentType,
            'frontpad_status' => $this->frontpadStatus,
            'only_if_need_client' => $this->onlyIfNeedClient,
            'cash_register_id' => $this->cashRegisterId,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
