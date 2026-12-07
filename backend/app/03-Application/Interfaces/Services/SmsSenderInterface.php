<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

/**
 * Outbound SMS port. Stage 9 ships a logging stub; the TurboSMS adapter lands
 * with the storefront (stage 10).
 */
interface SmsSenderInterface
{
    public function send(string $phone, string $message): void;
}
