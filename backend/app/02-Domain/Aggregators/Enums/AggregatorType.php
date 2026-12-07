<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\Enums;

/**
 * Delivery aggregators that push orders into the system through a webhook.
 * `glovo` is live; `bolt` is a reserved placeholder so a new aggregator is
 * added by registering an adapter, not by changing the pipeline.
 */
enum AggregatorType: string
{
    case Glovo = 'glovo';
    case Bolt = 'bolt';

    public function getValue(): string
    {
        return $this->value;
    }
}
