<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Checkbox;

use App\Application\Interfaces\Services\CheckboxClientInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Real Checkbox (checkbox.in.ua) cashier client. Stateful: signIn() records the
 * license key + session token reused by later calls. prod/dev base URL is
 * chosen by the register's is_production flag. Business errors never throw —
 * they return a falsy/null result so the fiscal pipeline can react.
 */
final class HttpCheckboxClient implements CheckboxClientInterface
{
    private const PROD_URL = 'https://api.checkbox.in.ua';

    private const DEV_URL = 'https://dev-api.checkbox.in.ua';

    private string $baseUrl = self::DEV_URL;

    private ?string $licenseKey = null;

    private ?string $token = null;

    public function signIn(string $login, string $password, string $licenseKey, bool $isProduction): bool
    {
        $this->baseUrl = $isProduction ? self::PROD_URL : self::DEV_URL;
        $this->licenseKey = $licenseKey;
        $this->token = null;

        try {
            $response = $this->request(withToken: false)
                ->post('/api/v1/cashier/signin', [
                    'login' => $login,
                    'password' => $password,
                ]);

            $token = $response->json('access_token');

            if (is_string($token) && $token !== '') {
                $this->token = $token;

                return true;
            }
        } catch (Throwable $e) {
            Log::warning('Checkbox signin failed', ['error' => $e->getMessage()]);
        }

        return false;
    }

    public function getShiftStatus(): ?string
    {
        try {
            $status = $this->request()->get('/api/v1/cashier/shift')->json('status');

            return is_string($status) ? $status : null;
        } catch (Throwable $e) {
            Log::warning('Checkbox shift status failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function getBalance(): int
    {
        try {
            $balance = $this->request()->get('/api/v1/cashier/shift')->json('balance.balance');

            return is_numeric($balance) ? (int) $balance : 0;
        } catch (Throwable $e) {
            return 0;
        }
    }

    public function createShift(): bool
    {
        return $this->ok(fn () => $this->request()->post('/api/v1/shifts'));
    }

    public function closeShift(): bool
    {
        return $this->ok(fn () => $this->request()->post('/api/v1/shifts/close'));
    }

    public function createReceipt(array $body): ?string
    {
        try {
            $uid = $this->request()->post('/api/v1/receipts/sell', $body)->json('id');

            return is_string($uid) ? $uid : null;
        } catch (Throwable $e) {
            Log::warning('Checkbox createReceipt failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function serviceReceipt(int $valueCents): bool
    {
        return $this->ok(fn () => $this->request()->post('/api/v1/receipts/service', [
            'payment' => [
                'type' => 'CASH',
                'value' => $valueCents,
                'label' => 'Готівка',
            ],
        ]));
    }

    public function getReceiptHtml(string $uid): ?string
    {
        try {
            $response = $this->request(withToken: false)->get('/api/v1/receipts/'.$uid.'/html');

            return $response->successful() ? $response->body() : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public function signOut(): void
    {
        try {
            $this->request()->post('/api/v1/cashier/signout');
        } catch (Throwable $e) {
            // Best-effort — a failed signout must not break the flow.
        } finally {
            $this->token = null;
        }
    }

    private function request(bool $withToken = true): PendingRequest
    {
        $request = Http::baseUrl($this->baseUrl)
            ->timeout(20)
            ->acceptJson()
            ->withHeaders([
                'X-License-Key' => (string) $this->licenseKey,
                'X-Client-Name' => 'panda-cashier',
                'X-Client-Version' => '1.0',
            ]);

        if ($withToken && !is_null($this->token)) {
            $request = $request->withToken($this->token);
        }

        return $request;
    }

    private function ok(callable $call): bool
    {
        try {
            return $call()->successful();
        } catch (Throwable $e) {
            Log::warning('Checkbox request failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
