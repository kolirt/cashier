<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Clients\RequestOtp;

use App\Shared\DTOs\DtoResponse;

final readonly class RequestOtpResponse extends DtoResponse
{
    public function __construct(
        public int $retryAfter,
    ) {}

    public function toArray(): array
    {
        return [
            'retry_after' => $this->retryAfter,
        ];
    }
}
