<?php

declare(strict_types=1);

namespace App\Domain\Example\Entities\Example\Events;

use App\Domain\Example\Entities\Example\Example;
use App\Shared\Events\Event;

final readonly class ExampleWasCreated extends Event
{
    public function __construct(
        public Example $example,
    ) {
        parent::__construct();
    }
}
