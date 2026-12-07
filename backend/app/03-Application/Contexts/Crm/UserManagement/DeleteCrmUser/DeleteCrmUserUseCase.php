<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\DeleteCrmUser;

use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DomainException;

final readonly class DeleteCrmUserUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private CrmUserGrantRepositoryInterface $grants,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteCrmUserInput $input): void
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::Delete,
        );

        if (CrmUserId::fromString($input->actingUserId)->equals(CrmUserId::fromString($input->id))) {
            throw new DomainException('You cannot delete your own account.');
        }

        $this->transaction->execute(function () use ($input) {
            $id = CrmUserId::fromString($input->id);

            $user = $this->users->lockForUpdate()->find($id);

            if (is_null($user)) {
                throw EntityNotFoundException::create('CrmUser', $input->id);
            }

            $this->grants->deleteForUser($id);
            $this->users->delete($id);
        });
    }
}
