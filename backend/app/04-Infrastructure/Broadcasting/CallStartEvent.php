<?php

declare(strict_types=1);

namespace App\Infrastructure\Broadcasting;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Real-time notification of an inbound call for a single operator. Broadcast on
 * the operator's private channel `call-center.{softphoneLogin}` when the ATS
 * webhook reports a call ringing on that softphone login. The payload is enough
 * for the operator workstation to pop the caller's client card by phone.
 */
final class CallStartEvent implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public string $softphoneLogin,
        public string $phone,
        public string $receivedAt,
    ) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('call-center.'.$this->softphoneLogin)];
    }

    public function broadcastAs(): string
    {
        return 'call.incoming';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'phone' => $this->phone,
            'receivedAt' => $this->receivedAt,
        ];
    }
}
