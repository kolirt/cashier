<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Frontpad;

use App\Application\Interfaces\Services\FrontpadClientInterface;
use App\Application\Interfaces\Services\SystemSettingsInterface;
use App\Application\Services\Frontpad\FrontpadResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Real Frontpad client. Talks to `app.frontpad.ru` over form-urlencoded POSTs,
 * authorizing with the single global `secret` (resolved from system settings,
 * falling back to config/env). When no secret is configured (e.g. local dev)
 * it returns a clean error result instead of hitting the network.
 */
final readonly class HttpFrontpadClient implements FrontpadClientInterface
{
    public function __construct(
        private SystemSettingsInterface $settings,
    ) {}

    public function newOrder(array $params): FrontpadResult
    {
        return $this->call('new_order', $params);
    }

    public function getClient(string $phone): FrontpadResult
    {
        return $this->call('get_client', ['client_phone' => $phone]);
    }

    public function getProducts(): FrontpadResult
    {
        return $this->call('get_products', []);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function call(string $method, array $params): FrontpadResult
    {
        $secret = $this->secret();

        if (is_null($secret) || $secret === '') {
            return FrontpadResult::failure('frontpad_secret_missing');
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('frontpad.timeout', 15))
                ->post(
                    config('frontpad.base_url').'?'.$method,
                    ['secret' => $secret, ...$params],
                );
        } catch (Throwable $e) {
            Log::warning('Frontpad request failed', ['method' => $method, 'error' => $e->getMessage()]);

            return FrontpadResult::failure('frontpad_request_failed');
        }

        $raw = $response->json();
        $raw = is_array($raw) ? $raw : [];

        if (($raw['result'] ?? null) === 'success') {
            return FrontpadResult::success(
                orderId: isset($raw['order_id']) ? (string) $raw['order_id'] : null,
                orderNumber: isset($raw['order_number']) ? (string) $raw['order_number'] : null,
                raw: $raw,
            );
        }

        $error = (string) ($raw['error'] ?? $raw['error_description'] ?? 'frontpad_error_'.$response->status());

        return FrontpadResult::failure($error, $raw);
    }

    private function secret(): ?string
    {
        return $this->settings->get('frontpad.secret')
            ?? (is_null(config('frontpad.secret')) ? null : (string) config('frontpad.secret'));
    }
}
