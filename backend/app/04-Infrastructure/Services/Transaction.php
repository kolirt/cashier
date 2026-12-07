<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Interfaces\Services\TransactionInterface;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class Transaction implements TransactionInterface
{
    /**
     * @throws Throwable
     */
    public function execute(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }
}
