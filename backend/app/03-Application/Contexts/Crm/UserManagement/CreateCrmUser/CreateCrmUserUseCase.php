<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\CreateCrmUser;

use App\Application\Contexts\Crm\UserManagement\Shared\CrmUserResponse;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PasswordHasherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\UserManagement\Entities\CrmUser\Contexts\CrmUserCrmContext;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserEmail;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserName;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\HashedPassword;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsAdmin;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\SoftphoneLogin;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;

final readonly class CreateCrmUserUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private PermissionCheckerInterface $permissions,
        private PasswordHasherInterface $hasher,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateCrmUserInput $input): CrmUserResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::Create,
        );

        $user = $this->transaction->execute(function () use ($input) {
            $user = CrmUserCrmContext::create(
                name: CrmUserName::fromString($input->name),
                email: CrmUserEmail::fromString($input->email),
                passwordHash: HashedPassword::fromString($this->hasher->hash($input->password)),
                isAdmin: IsAdmin::fromBool(false),
                isActive: IsActive::fromBool($input->isActive),
                softphoneLogin: is_null($input->softphoneLogin) ? null : SoftphoneLogin::fromString($input->softphoneLogin),
            )->getUser();

            $this->users->save($user);

            return $user;
        });

        $this->eventDispatcher->dispatchAll([$user]);

        return CrmUserResponse::fromEntity($user);
    }
}
