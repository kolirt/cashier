<?php

declare(strict_types=1);

namespace App\Domain\Example\Entities\Example\Contexts;

use App\Domain\Example\Entities\Example\Events\ExampleWasCreated;
use App\Domain\Example\Entities\Example\Example;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleName;

final readonly class ExampleCrmContext
{
    public function __construct(
        private Example $example,
    ) {}

    public static function create(
        ExampleName $name,
    ): self {
        $example = Example::create(
            name: $name,
        );

        $example->recordEvent(new ExampleWasCreated($example));

        return new self($example);
    }

    public function getExample(): Example
    {
        return $this->example;
    }
}
