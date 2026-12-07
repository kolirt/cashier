<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\GetFiscalCondition;

final readonly class GetFiscalConditionInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
