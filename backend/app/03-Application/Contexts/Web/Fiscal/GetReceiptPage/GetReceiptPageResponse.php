<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Fiscal\GetReceiptPage;

use App\Shared\DTOs\DtoResponse;

final readonly class GetReceiptPageResponse extends DtoResponse
{
    public function __construct(
        public string $uid,
        public string $html,
    ) {}

    public function toArray(): array
    {
        return [
            'uid' => $this->uid,
            'html' => $this->html,
        ];
    }
}
