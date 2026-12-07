<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * The operator's softphone/ATS login. Inbound-call webhooks identify the
 * operator by this login so the incoming call can be pushed to their private
 * call-center channel.
 */
final readonly class SoftphoneLogin extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 100) {
            throw new DomainException('Softphone-логін не може перевищувати 100 символів.');
        }
    }
}
