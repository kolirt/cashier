<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Tag\Events;

use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Shared\Events\Event;

final readonly class TagWasDeleted extends Event
{
    public function __construct(
        public TagId $tagId,
    ) {
        parent::__construct();
    }
}
