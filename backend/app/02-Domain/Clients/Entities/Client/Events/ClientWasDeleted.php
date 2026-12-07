<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\Events;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Shared\Events\Event;

final readonly class ClientWasDeleted extends Event
{
    public function __construct(
        public ClientId $clientId,
    ) {
        parent::__construct();
    }
}
