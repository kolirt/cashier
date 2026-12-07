<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\Page\Events;

use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Shared\Events\Event;

final readonly class PageWasDeleted extends Event
{
    public function __construct(
        public PageId $pageId,
    ) {
        parent::__construct();
    }
}
