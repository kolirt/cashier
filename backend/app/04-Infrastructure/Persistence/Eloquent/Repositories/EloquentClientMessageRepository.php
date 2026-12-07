<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\ClientMessage\ClientMessageRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Infrastructure\Persistence\Eloquent\Models\ClientMessageModel;
use App\Shared\ValueObjects\Ulid;
use DateTimeImmutable;

final class EloquentClientMessageRepository implements ClientMessageRepositoryInterface
{
    public function createOtp(
        ClientId $clientId,
        string $message,
        string $otpCode,
        DateTimeImmutable $expiresAt,
        ?string $regionId = null,
    ): void {
        ClientMessageModel::query()->create([
            'id' => Ulid::generate()->getValueAsBinary(),
            'client_id' => $clientId->getValueAsBinary(),
            'region_id' => is_null($regionId) ? null : Ulid::fromString($regionId)->getValueAsBinary(),
            'message' => $message,
            'is_otp' => true,
            'otp_code' => $otpCode,
            'otp_expires_at' => $expiresAt,
        ]);
    }

    public function consumeOtp(ClientId $clientId, string $otpCode, DateTimeImmutable $now): bool
    {
        /** @var ClientMessageModel|null $message */
        $message = ClientMessageModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->where('is_otp', true)
            ->whereNull('consumed_at')
            ->where('otp_expires_at', '>=', $now)
            ->orderByDesc('created_at')
            ->first();

        if (is_null($message) || !hash_equals((string) $message->otp_code, $otpCode)) {
            return false;
        }

        $message->consumed_at = $now;
        $message->save();

        return true;
    }

    public function latestOtpSentAt(ClientId $clientId): ?DateTimeImmutable
    {
        /** @var ClientMessageModel|null $message */
        $message = ClientMessageModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->where('is_otp', true)
            ->orderByDesc('created_at')
            ->first();

        return is_null($message?->created_at)
            ? null
            : DateTimeImmutable::createFromInterface($message->created_at);
    }
}
