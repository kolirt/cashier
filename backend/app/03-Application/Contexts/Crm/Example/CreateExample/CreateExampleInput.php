<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Example\CreateExample;

final readonly class CreateExampleInput
{
    public function __construct(
        public string $name,
    ) {}
}
