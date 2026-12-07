<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\ClientTransaction\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;

/**
 * A signed ledger delta in cents: positive for credits, negative for debits.
 */
final readonly class TransactionAmount extends ValueObjectInteger {}
