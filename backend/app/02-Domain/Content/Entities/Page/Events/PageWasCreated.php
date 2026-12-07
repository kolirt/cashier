<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\Page\Events;

use App\Domain\Content\Entities\Page\Page;
use App\Shared\Events\Event;

final readonly class PageWasCreated extends Event
{
    public function __construct(
        public Page $page,
    ) {
        parent::__construct();
    }
}
