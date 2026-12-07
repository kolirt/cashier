<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Option\Events;

use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Shared\Events\Event;

final readonly class OptionWasDeleted extends Event
{
    public function __construct(
        public OptionId $optionId,
    ) {
        parent::__construct();
    }
}
