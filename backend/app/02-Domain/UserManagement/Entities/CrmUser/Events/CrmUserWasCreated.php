<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser\Events;

use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Shared\Events\Event;

final readonly class CrmUserWasCreated extends Event
{
    public function __construct(
        public CrmUser $user,
    ) {
        parent::__construct();
    }
}
