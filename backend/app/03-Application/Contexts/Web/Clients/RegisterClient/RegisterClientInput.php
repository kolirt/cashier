<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Clients\RegisterClient;

final readonly class RegisterClientInput
{
    public function __construct(
        public string $shopId,
        public string $method,
        public ?string $name = null,
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $password = null,
        public ?string $googleId = null,
    ) {}
}
