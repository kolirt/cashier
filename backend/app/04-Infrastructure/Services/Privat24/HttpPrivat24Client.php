<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Privat24;

use App\Application\Interfaces\Services\Privat24ClientInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Read-only Privat24 merchant API client. Auth is the per-register `token`
 * (optionally through a `proxy`). Responses come back in win1251 and are
 * transcoded to utf8.
 */
final class HttpPrivat24Client implements Privat24ClientInterface
{
    private const BASE_URL = 'https://acp.privatbank.ua/api/';

    public function getBalances(array $config): array
    {
        return $this->get('statements/balance', $config);
    }

    public function getTransactions(array $config, array $filter = []): array
    {
        return $this->get('statements/transactions', $config, $filter);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $config, array $query = []): array
    {
        try {
            $response = $this->request($config)->get($path, $query);

            $body = $response->body();

            if (!mb_detect_encoding($body, 'UTF-8', true)) {
                $body = mb_convert_encoding($body, 'UTF-8', 'Windows-1251');
            }

            $decoded = json_decode($body, true);

            return is_array($decoded) ? $decoded : [];
        } catch (Throwable $e) {
            Log::warning('Privat24 request failed', ['path' => $path, 'error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function request(array $config): PendingRequest
    {
        $request = Http::baseUrl(self::BASE_URL)
            ->timeout(20)
            ->acceptJson()
            ->withHeaders([
                'token' => (string) ($config['token'] ?? ''),
            ]);

        $proxy = $config['proxy'] ?? null;

        if (is_string($proxy) && $proxy !== '') {
            $request = $request->withOptions(['proxy' => $proxy]);
        }

        return $request;
    }
}
