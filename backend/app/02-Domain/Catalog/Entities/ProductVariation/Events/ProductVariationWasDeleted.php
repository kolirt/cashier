<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\ProductVariation\Events;

use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Shared\Events\Event;

final readonly class ProductVariationWasDeleted extends Event
{
    public function __construct(
        public ProductVariationId $productVariationId,
    ) {
        parent::__construct();
    }
}
