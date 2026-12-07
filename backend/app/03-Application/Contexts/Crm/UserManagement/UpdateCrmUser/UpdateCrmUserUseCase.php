<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\UpdateCrmUser;

use App\Application\Contexts\Crm\UserManagement\Shared\CrmUserResponse;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Services\PasswordHasherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\UserManagement\Entities\CrmUser\Contexts\CrmUserCrmContext;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserEmail;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserName;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\HashedPassword;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\SoftphoneLogin;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class UpdateCrmUserUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private PermissionCheckerInterface $permissions,
        private PasswordHasherInterface $hasher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateCrmUserInput $input): CrmUserResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::Update,
        );

        $user = $this->transaction->execute(function () use ($input) {
            $user = $this->users->lockForUpdate()->find(CrmUserId::fromString($input->id));

            if (is_null($user)) {
                throw EntityNotFoundException::create('CrmUser', $input->id);
            }

            $context = new CrmUserCrmContext($user);
            $context
                ->rename(CrmUserName::fromString($input->name))
                ->changeEmail(CrmUserEmail::fromString($input->email));

            if (!is_null($input->password)) {
                $context->changePassword(HashedPassword::fromString($this->hasher->hash($input->password)));
            }

            if ($input->softphoneLoginProvided) {
                $context->changeSoftphoneLogin(
                    is_null($input->softphoneLogin) ? null : SoftphoneLogin::fromString($input->softphoneLogin),
                );
            }

            $this->users->save($user);

            return $user;
        });

        return CrmUserResponse::fromEntity($user);
    }
}
