<?php

declare(strict_types=1);

namespace App\Application\Contexts\Callback\Softphone;

use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Domain\UserManagement\Entities\CrmUser\CrmUser;

/**
 * Resolves the operator an inbound ATS call belongs to. The softphone webhook
 * carries the operator's softphone login and the ringing caller number; we look
 * up the CRM user by that login so the controller can push the call to their
 * private channel. Returns null (no operator, no broadcast) without failing.
 */
final readonly class HandleSoftphoneCallbackUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
    ) {}

    public function execute(string $login): ?CrmUser
    {
        if (trim($login) === '') {
            return null;
        }

        $user = $this->users->findBySoftphoneLogin($login);

        if (is_null($user) || !$user->getIsActive()->getValue()) {
            return null;
        }

        return $user;
    }
}
