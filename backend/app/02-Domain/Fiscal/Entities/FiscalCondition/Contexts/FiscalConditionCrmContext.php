<?php

declare(strict_types=1);

namespace App\Domain\Fiscal\Entities\FiscalCondition\Contexts;

use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\FiscalCondition\FiscalCondition;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;

final readonly class FiscalConditionCrmContext
{
    public function __construct(
        private FiscalCondition $condition,
    ) {}

    public static function create(
        ShopId $shopId,
        string $paymentType,
        string $frontpadStatus,
        bool $onlyIfNeedClient,
        CashRegisterId $cashRegisterId,
    ): self {
        return new self(FiscalCondition::create(
            shopId: $shopId,
            paymentType: $paymentType,
            frontpadStatus: $frontpadStatus,
            onlyIfNeedClient: $onlyIfNeedClient,
            cashRegisterId: $cashRegisterId,
        ));
    }

    public function edit(
        string $paymentType,
        string $frontpadStatus,
        bool $onlyIfNeedClient,
        CashRegisterId $cashRegisterId,
    ): self {
        $this->condition->changePaymentType($paymentType);
        $this->condition->changeFrontpadStatus($frontpadStatus);
        $this->condition->changeOnlyIfNeedClient($onlyIfNeedClient);
        $this->condition->changeCashRegisterId($cashRegisterId);

        return $this;
    }

    public function getCondition(): FiscalCondition
    {
        return $this->condition;
    }
}
