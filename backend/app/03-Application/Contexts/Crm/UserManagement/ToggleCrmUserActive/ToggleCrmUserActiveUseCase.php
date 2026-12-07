<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\ToggleCrmUserActive;

use App\Application\Contexts\Crm\UserManagement\Shared\CrmUserResponse;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\UserManagement\Entities\CrmUser\Contexts\CrmUserCrmContext;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsActive;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DomainException;

final readonly class ToggleCrmUserActiveUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleCrmUserActiveInput $input): CrmUserResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::Update,
        );

        if (CrmUserId::fromString($input->actingUserId)->equals(CrmUserId::fromString($input->id))) {
            throw new DomainException('You cannot change your own active status.');
        }

        $user = $this->transaction->execute(function () use ($input) {
            $user = $this->users->lockForUpdate()->find(CrmUserId::fromString($input->id));

            if (is_null($user)) {
                throw EntityNotFoundException::create('CrmUser', $input->id);
            }

            (new CrmUserCrmContext($user))
                ->setActive(IsActive::fromBool(!$user->getIsActive()->getValue()));

            $this->users->save($user);

            return $user;
        });

        return CrmUserResponse::fromEntity($user);
    }
}
