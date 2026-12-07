<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser;

use App\Domain\UserManagement\Entities\CrmUser\Traits\CrmUserGuards;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserEmail;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserName;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\HashedPassword;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsAdmin;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\SoftphoneLogin;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class CrmUser extends Entity
{
    use CrmUserGuards;

    public function __construct(
        protected CrmUserId $id,
        protected CrmUserName $name,
        protected CrmUserEmail $email,
        protected HashedPassword $passwordHash,
        protected IsAdmin $isAdmin,
        protected IsActive $isActive,
        protected ?SoftphoneLogin $softphoneLogin,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        CrmUserName $name,
        CrmUserEmail $email,
        HashedPassword $passwordHash,
        IsAdmin $isAdmin,
        IsActive $isActive,
        ?SoftphoneLogin $softphoneLogin = null,
    ): static {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: CrmUserId::generate(),
            name: $name,
            email: $email,
            passwordHash: $passwordHash,
            isAdmin: $isAdmin,
            isActive: $isActive,
            softphoneLogin: $softphoneLogin,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['name', 'email', 'passwordHash', 'isActive', 'softphoneLogin'];
    }
}
