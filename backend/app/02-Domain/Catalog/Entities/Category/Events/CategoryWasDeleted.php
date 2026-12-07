<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Category\Events;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Shared\Events\Event;

final readonly class CategoryWasDeleted extends Event
{
    public function __construct(
        public CategoryId $categoryId,
    ) {
        parent::__construct();
    }
}
