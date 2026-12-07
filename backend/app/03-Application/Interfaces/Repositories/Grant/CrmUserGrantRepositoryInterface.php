<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Grant;

use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;

interface CrmUserGrantRepositoryInterface
{
    /** @return array<Grant> */
    public function findForUser(CrmUserId $userId): array;

    /**
     * Replace the whole grant set for a user (delete existing, insert new).
     *
     * @param  array<Grant>  $grants
     */
    public function replaceForUser(CrmUserId $userId, array $grants): void;

    public function deleteForUser(CrmUserId $userId): void;
}
