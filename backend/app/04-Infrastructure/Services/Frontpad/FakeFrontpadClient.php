<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Frontpad;

use App\Application\Interfaces\Services\FrontpadClientInterface;
use App\Application\Services\Frontpad\FrontpadResult;

/**
 * Deterministic in-memory Frontpad client for tests. Bound as a singleton in
 * the testing environment so a test and the queued job that resolves it share
 * the same recorded state. Configure the next outcome via willSucceed()/
 * willFail(); every newOrder() call is recorded in $calls.
 */
final class FakeFrontpadClient implements FrontpadClientInterface
{
    private bool $shouldFail = false;

    private string $orderId = '900001';

    private string $orderNumber = 'A-1';

    private string $error = 'frontpad_error';

    /** @var list<array<string, mixed>> */
    public array $calls = [];

    public function willSucceed(string $orderId = '900001', string $orderNumber = 'A-1'): self
    {
        $this->shouldFail = false;
        $this->orderId = $orderId;
        $this->orderNumber = $orderNumber;

        return $this;
    }

    public function willFail(string $error = 'frontpad_error'): self
    {
        $this->shouldFail = true;
        $this->error = $error;

        return $this;
    }

    public function newOrder(array $params): FrontpadResult
    {
        $this->calls[] = $params;

        if ($this->shouldFail) {
            return FrontpadResult::failure($this->error, ['result' => 'error', 'error' => $this->error]);
        }

        return FrontpadResult::success($this->orderId, $this->orderNumber, [
            'result' => 'success',
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
        ]);
    }

    public function getClient(string $phone): FrontpadResult
    {
        return FrontpadResult::success(null, null, ['result' => 'success']);
    }

    public function getProducts(): FrontpadResult
    {
        return FrontpadResult::success(null, null, ['result' => 'success', 'products' => []]);
    }
}
