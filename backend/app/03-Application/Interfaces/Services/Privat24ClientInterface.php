<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

/**
 * Read-only port for the Privat24 merchant API (balances + statements). The
 * per-register token/proxy come from the cash register's `privat24_config`.
 */
interface Privat24ClientInterface
{
    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function getBalances(array $config): array;

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    public function getTransactions(array $config, array $filter = []): array;
}
