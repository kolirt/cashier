<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\Events;

use App\Domain\Clients\Entities\Client\Client;
use App\Shared\Events\Event;

final readonly class ClientWasUpdated extends Event
{
    public function __construct(
        public Client $client,
    ) {
        parent::__construct();
    }
}
