<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectBoolean;

/**
 * A generic boolean switch on promo entities (stacking, single-use,
 * personal, first-order-only flags).
 */
readonly class Flag extends ValueObjectBoolean {}
