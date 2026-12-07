<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\Shared;

use App\Shared\DTOs\DtoResponse;

final readonly class PageFileResponse extends DtoResponse
{
    public function __construct(
        public string $uuid,
        public string $url,
    ) {}

    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'url' => $this->url,
        ];
    }
}
