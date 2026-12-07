<?php

declare(strict_types=1);

namespace App\Domain\Aggregators\Entities\AggregatorIncomingOrder\Enums;

/**
 * Lifecycle of a raw aggregator webhook: stored on arrival (`received`),
 * transformed into an internal order (`processed`), rejected/errored
 * (`failed`), or cancelled by the aggregator (`canceled`).
 */
enum IncomingOrderStatus: string
{
    case Received = 'received';
    case Processed = 'processed';
    case Failed = 'failed';
    case Canceled = 'canceled';

    public function getValue(): string
    {
        return $this->value;
    }
}
