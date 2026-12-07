<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser\Traits;

trait CrmUserGuards
{
    // No invariant guards yet; activity/admin rules are enforced by the
    // application layer (self-deletion, permission checks).
}
