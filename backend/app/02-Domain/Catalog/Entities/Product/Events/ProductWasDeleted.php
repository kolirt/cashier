<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Product\Events;

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Shared\Events\Event;

final readonly class ProductWasDeleted extends Event
{
    public function __construct(
        public ProductId $productId,
    ) {
        parent::__construct();
    }
}
