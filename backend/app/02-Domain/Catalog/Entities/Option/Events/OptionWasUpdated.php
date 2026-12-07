<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Option\Events;

use App\Domain\Catalog\Entities\Option\Option;
use App\Shared\Events\Event;

final readonly class OptionWasUpdated extends Event
{
    public function __construct(
        public Option $option,
    ) {
        parent::__construct();
    }
}
