<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Auth\Shared;

use App\Shared\DTOs\DtoResponse;

final readonly class AuthUserResponse extends DtoResponse
{
    /**
     * @param  list<array<string, mixed>>  $grants  Compact grant list for UI gating.
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public bool $isAdmin,
        public bool $isActive,
        public ?string $softphoneLogin,
        public array $grants,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_admin' => $this->isAdmin,
            'is_active' => $this->isActive,
            'softphone_login' => $this->softphoneLogin,
            'grants' => $this->grants,
        ];
    }
}
