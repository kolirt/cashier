<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Callback\Http\Controllers;

use App\Application\Contexts\Callback\Frontpad\HandleFrontpadCallbackUseCase;
use App\Infrastructure\Broadcasting\OrderBroadcast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Frontpad status callback. Frontpad posts (or gets) `order_id` (its own order
 * id) and `status` (a numeric status code). We match the order by frontpad id,
 * store the code, and answer 200 — Frontpad only needs an acknowledgement. When
 * matched, the change is pushed to the operators' board.
 */
final readonly class FrontpadController
{
    public function handle(Request $request, HandleFrontpadCallbackUseCase $useCase): JsonResponse
    {
        $frontpadId = (string) $request->input('order_id', '');
        $status = (string) $request->input('status', '');

        $order = $useCase->execute($frontpadId, $status);

        if (!is_null($order)) {
            event(OrderBroadcast::fromOrder($order, 'updated'));
        }

        return response()->json(['result' => 'success']);
    }
}
