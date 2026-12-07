<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ClientMessage;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use DateTimeImmutable;

interface ClientMessageRepositoryInterface
{
    /**
     * Persist an outbound OTP message for a client. Returns nothing — the row
     * is the durable record consumed by the (stubbed) sender.
     */
    public function createOtp(
        ClientId $clientId,
        string $message,
        string $otpCode,
        DateTimeImmutable $expiresAt,
        ?string $regionId = null,
    ): void;

    /**
     * Consume the latest active (unspent, unexpired) OTP for the client when
     * its code matches, marking it spent. Returns whether a valid OTP was
     * consumed.
     */
    public function consumeOtp(ClientId $clientId, string $otpCode, DateTimeImmutable $now): bool;

    /**
     * The creation time of the client's most recent OTP, for the resend
     * cooldown. Null when the client has never been sent one.
     */
    public function latestOtpSentAt(ClientId $clientId): ?DateTimeImmutable;
}
