<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\UpdateFiscalCondition;

final readonly class UpdateFiscalConditionInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
        public string $paymentType,
        public string $frontpadStatus,
        public bool $onlyIfNeedClient,
        public string $cashRegisterId,
    ) {}
}
