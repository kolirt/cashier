<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Interfaces\Services\SmsSenderInterface;
use Illuminate\Support\Facades\Log;

/**
 * Stage-9 SMS stub: records the outbound message to the log. The TurboSMS
 * adapter replaces this binding at the storefront stage.
 */
final class LogSmsSender implements SmsSenderInterface
{
    public function send(string $phone, string $message): void
    {
        Log::info('SMS (stub)', ['phone' => $phone, 'message' => $message]);
    }
}
