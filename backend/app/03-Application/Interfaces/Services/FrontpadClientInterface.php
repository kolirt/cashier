<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

use App\Application\Services\Frontpad\FrontpadResult;

/**
 * Port for the Frontpad HTTP API. Authorization is a single global `secret`
 * sent in the request body. Implementations must never throw on a business
 * error — they return a FrontpadResult with `ok: false` instead.
 */
interface FrontpadClientInterface
{
    /**
     * Create an order (`new_order`).
     *
     * @param  array<string, mixed>  $params
     */
    public function newOrder(array $params): FrontpadResult;

    /**
     * Look up a client by phone (`get_client`).
     */
    public function getClient(string $phone): FrontpadResult;

    /**
     * Fetch the products catalog (`get_products`).
     */
    public function getProducts(): FrontpadResult;
}
