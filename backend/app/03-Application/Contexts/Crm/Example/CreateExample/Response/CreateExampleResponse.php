<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Example\CreateExample\Response;

use App\Application\Contexts\Crm\Example\CreateExample\CreateExampleOutput;
use App\Shared\DTOs\DtoResponse;

final readonly class CreateExampleResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromOutput(CreateExampleOutput $output): self
    {
        return new self(
            id: $output->id,
            createdAt: $output->createdAt->format('c'),
            updatedAt: $output->updatedAt->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
