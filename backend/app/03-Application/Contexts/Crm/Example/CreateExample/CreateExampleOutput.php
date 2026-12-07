<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Example\CreateExample;

use DateTimeImmutable;

final readonly class CreateExampleOutput
{
    public function __construct(
        public string $id,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {}
}
