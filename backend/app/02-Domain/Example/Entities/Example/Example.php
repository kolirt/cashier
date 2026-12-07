<?php

declare(strict_types=1);

namespace App\Domain\Example\Entities\Example;

use App\Domain\Example\Entities\Example\Traits\ExampleGuards;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleId;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleName;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class Example extends Entity
{
    use ExampleGuards;

    public function __construct(
        protected ExampleId $id,
        protected ExampleName $name,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        ExampleName $name,
    ): static {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ExampleId::generate(),
            name: $name,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['name'];
    }
}
