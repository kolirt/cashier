<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

use Closure;

interface TransactionInterface
{
    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function execute(Closure $callback): mixed;
}
