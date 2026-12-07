<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\Shared;

use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Shared\DTOs\DtoResponse;

final readonly class CrmUserResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public bool $isAdmin,
        public bool $isActive,
        public ?string $softphoneLogin,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(CrmUser $user): self
    {
        return new self(
            id: $user->getId()->getValueAsString(),
            name: $user->getName()->getValue(),
            email: $user->getEmail()->getValue(),
            isAdmin: $user->getIsAdmin()->getValue(),
            isActive: $user->getIsActive()->getValue(),
            softphoneLogin: $user->getSoftphoneLogin()?->getValue(),
            createdAt: $user->getCreatedAt()->format('c'),
            updatedAt: $user->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_admin' => $this->isAdmin,
            'is_active' => $this->isActive,
            'softphone_login' => $this->softphoneLogin,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
