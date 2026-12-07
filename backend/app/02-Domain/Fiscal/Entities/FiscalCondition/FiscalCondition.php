<?php

declare(strict_types=1);

namespace App\Domain\Fiscal\Entities\FiscalCondition;

use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\FiscalCondition\ValueObjects\FiscalConditionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * The rule that routes a fiscal receipt to a cash register: for a given shop +
 * origin payment type + Frontpad status, sign on this register. Optionally only
 * when the customer explicitly requested a receipt (`onlyIfNeedClient`). The
 * (shop, payment_type, frontpad_status) triple is unique.
 */
final class FiscalCondition extends Entity
{
    public function __construct(
        protected FiscalConditionId $id,
        protected ShopId $shopId,
        protected string $paymentType,
        protected string $frontpadStatus,
        protected bool $onlyIfNeedClient,
        protected CashRegisterId $cashRegisterId,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        ShopId $shopId,
        string $paymentType,
        string $frontpadStatus,
        bool $onlyIfNeedClient,
        CashRegisterId $cashRegisterId,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: FiscalConditionId::generate(),
            shopId: $shopId,
            paymentType: $paymentType,
            frontpadStatus: $frontpadStatus,
            onlyIfNeedClient: $onlyIfNeedClient,
            cashRegisterId: $cashRegisterId,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['paymentType', 'frontpadStatus', 'onlyIfNeedClient', 'cashRegisterId'];
    }
}
