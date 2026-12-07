<?php

declare(strict_types=1);

namespace App\Application\Services\Frontpad;

/**
 * Normalized result of a Frontpad API call. `ok` is true only when Frontpad
 * answered `result: success`; otherwise `error` carries the reason and `raw`
 * holds the full decoded response for logging/diagnostics.
 */
final readonly class FrontpadResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public bool $ok,
        public ?string $orderId = null,
        public ?string $orderNumber = null,
        public ?string $error = null,
        public array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function success(?string $orderId, ?string $orderNumber, array $raw = []): self
    {
        return new self(ok: true, orderId: $orderId, orderNumber: $orderNumber, raw: $raw);
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function failure(string $error, array $raw = []): self
    {
        return new self(ok: false, error: $error, raw: $raw);
    }
}
