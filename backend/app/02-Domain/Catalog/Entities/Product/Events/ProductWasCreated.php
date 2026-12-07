<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Product\Events;

use App\Domain\Catalog\Entities\Product\Product;
use App\Shared\Events\Event;

final readonly class ProductWasCreated extends Event
{
    public function __construct(
        public Product $product,
    ) {
        parent::__construct();
    }
}
