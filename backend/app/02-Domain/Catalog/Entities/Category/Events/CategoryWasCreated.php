<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Category\Events;

use App\Domain\Catalog\Entities\Category\Category;
use App\Shared\Events\Event;

final readonly class CategoryWasCreated extends Event
{
    public function __construct(
        public Category $category,
    ) {
        parent::__construct();
    }
}
