<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\Shared;

use App\Shared\DTOs\DtoResponse;

final readonly class PageWithAdditionsResponse extends DtoResponse
{
    /**
     * @param  list<PageAdditionResponse>  $additions
     */
    public function __construct(
        public PageResponse $page,
        public array $additions,
    ) {}

    public function toArray(): array
    {
        return [
            ...$this->page->toArray(),
            'additions' => array_map(
                fn (PageAdditionResponse $addition) => $addition->toArray(),
                $this->additions,
            ),
        ];
    }
}
