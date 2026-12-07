<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Clients\LoginClient;

final readonly class LoginClientInput
{
    public function __construct(
        public string $shopId,
        public string $method,
        public ?string $email = null,
        public ?string $password = null,
        public ?string $phone = null,
        public ?string $otp = null,
        public ?string $googleId = null,
    ) {}
}
