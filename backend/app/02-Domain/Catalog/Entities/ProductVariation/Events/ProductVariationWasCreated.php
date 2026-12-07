<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\ProductVariation\Events;

use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Shared\Events\Event;

final readonly class ProductVariationWasCreated extends Event
{
    public function __construct(
        public ProductVariation $productVariation,
    ) {
        parent::__construct();
    }
}
