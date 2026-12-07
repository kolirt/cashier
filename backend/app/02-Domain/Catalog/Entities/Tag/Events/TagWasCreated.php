<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Tag\Events;

use App\Domain\Catalog\Entities\Tag\Tag;
use App\Shared\Events\Event;

final readonly class TagWasCreated extends Event
{
    public function __construct(
        public Tag $tag,
    ) {
        parent::__construct();
    }
}
