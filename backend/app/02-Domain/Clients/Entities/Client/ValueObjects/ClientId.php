<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\ValueObjects;

use App\Shared\ValueObjects\Ulid;

/**
 * The client identity of the Clients bounded context. Promo (personal
 * certificates) references clients through this VO the same way Catalog
 * references RegionId.
 */
final readonly class ClientId extends Ulid {}
