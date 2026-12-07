<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\Traits;

use DomainException;

trait ClientGuards
{
    /**
     * A client must be reachable through at least one identifier: a phone, an
     * email, or a linked Google account. A purely anonymous record carries no
     * meaning.
     */
    public function guard(): void
    {
        if (is_null($this->phone) && is_null($this->email) && is_null($this->googleId)) {
            throw new DomainException('Клієнт повинен мати телефон, email або Google-акаунт.');
        }
    }
}
