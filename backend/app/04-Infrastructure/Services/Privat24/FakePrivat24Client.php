<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Privat24;

use App\Application\Interfaces\Services\Privat24ClientInterface;

/**
 * Deterministic Privat24 client for tests — returns fixed balances/statements.
 */
final class FakePrivat24Client implements Privat24ClientInterface
{
    public function getBalances(array $config): array
    {
        return [
            'balances' => [
                ['acc' => 'UA000000000000000000000000000', 'balanceOut' => '1234.56', 'currency' => 'UAH'],
            ],
        ];
    }

    public function getTransactions(array $config, array $filter = []): array
    {
        return [
            'transactions' => [
                ['ref' => 'TX-1', 'amount' => '100.00', 'currency' => 'UAH', 'trandate' => '2026-07-01'],
            ],
        ];
    }
}
