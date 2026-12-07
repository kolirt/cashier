<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\CreateFiscalCondition;

final readonly class CreateFiscalConditionInput
{
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public string $paymentType,
        public string $frontpadStatus,
        public bool $onlyIfNeedClient,
        public string $cashRegisterId,
    ) {}
}
