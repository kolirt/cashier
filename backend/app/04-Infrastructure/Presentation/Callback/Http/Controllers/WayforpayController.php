<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Callback\Http\Controllers;

use App\Application\Contexts\Callback\Wayforpay\HandleWayforpayCallbackUseCase;
use Illuminate\Http\Request;

final readonly class WayforpayController
{
    /**
     * WayForPay posts the transaction result as a JSON body (occasionally as a
     * single form field holding the JSON). The response is the signed `accept`
     * acknowledgement WayForPay expects, returned as raw JSON.
     */
    public function handle(Request $request, string $shop, HandleWayforpayCallbackUseCase $useCase)
    {
        $payload = $request->json()->all();

        if ($payload === []) {
            $raw = array_key_first($request->all());
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $payload = is_array($decoded) ? $decoded : $request->all();
        }

        return response()->json($useCase->execute($shop, $payload));
    }
}
