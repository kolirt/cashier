<?php

declare(strict_types=1);

use App\Infrastructure\Presentation\Callback\Http\Controllers;

// Callback routes — server-to-server webhook endpoints (payment providers, etc.).

// WayForPay payment webhook. Readable path with the shop id as a route param;
// the handler resolves the shop and verifies the signature.
Route::post('wayforpay/{shop}', [Controllers\WayforpayController::class, 'handle']);

// Frontpad order status callback. Frontpad may call this with GET or POST, so
// accept ANY method. Matches the order by frontpad id and stores the code.
Route::any('frontpad', [Controllers\FrontpadController::class, 'handle']);

// Inbound ATS/softphone webhook. Posts `{login, number}`; resolves the operator
// by softphone login and broadcasts the incoming call to their private channel.
Route::post('softphone', [Controllers\SoftphoneController::class, 'handle']);

// Delivery aggregators (Glovo, Bolt, …). Generic endpoint: the {aggregator}
// key selects the adapter, {shop} is a ULID or a domain. Constrained to known
// keys so it never shadows the payment webhooks above.
Route::post('{aggregator}/{shop}', [Controllers\AggregatorController::class, 'handle'])
    ->where('aggregator', 'glovo|bolt');

Route::get('/', fn () => abort(404));
