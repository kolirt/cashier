<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser\Contexts;

use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Domain\UserManagement\Entities\CrmUser\Events\CrmUserWasCreated;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserEmail;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserName;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\HashedPassword;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsAdmin;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\SoftphoneLogin;

final readonly class CrmUserCrmContext
{
    public function __construct(
        private CrmUser $user,
    ) {}

    public static function create(
        CrmUserName $name,
        CrmUserEmail $email,
        HashedPassword $passwordHash,
        IsAdmin $isAdmin,
        IsActive $isActive,
        ?SoftphoneLogin $softphoneLogin = null,
    ): self {
        $user = CrmUser::create(
            name: $name,
            email: $email,
            passwordHash: $passwordHash,
            isAdmin: $isAdmin,
            isActive: $isActive,
            softphoneLogin: $softphoneLogin,
        );

        $user->recordEvent(new CrmUserWasCreated($user));

        return new self($user);
    }

    public function changeSoftphoneLogin(?SoftphoneLogin $softphoneLogin): self
    {
        $this->user->changeSoftphoneLogin($softphoneLogin);

        return $this;
    }

    public function rename(CrmUserName $name): self
    {
        $this->user->changeName($name);

        return $this;
    }

    public function changeEmail(CrmUserEmail $email): self
    {
        $this->user->changeEmail($email);

        return $this;
    }

    public function changePassword(HashedPassword $passwordHash): self
    {
        $this->user->changePasswordHash($passwordHash);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->user->changeIsActive($isActive);

        return $this;
    }

    public function getUser(): CrmUser
    {
        return $this->user;
    }
}
