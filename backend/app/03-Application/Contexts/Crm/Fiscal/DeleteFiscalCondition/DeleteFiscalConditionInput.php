<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\DeleteFiscalCondition;

final readonly class DeleteFiscalConditionInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
