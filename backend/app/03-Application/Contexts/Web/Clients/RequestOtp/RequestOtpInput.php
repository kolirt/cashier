<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Clients\RequestOtp;

final readonly class RequestOtpInput
{
    public function __construct(
        public string $shopId,
        public string $phone,
    ) {}
}
