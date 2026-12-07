<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Http\Controllers;

use App\Application\Contexts\Web\Fiscal\GetReceiptPage\GetReceiptPageInput;
use App\Application\Contexts\Web\Fiscal\GetReceiptPage\GetReceiptPageUseCase;
use Illuminate\Http\Request;

final readonly class ReceiptController
{
    public function show(Request $request, string $uid, GetReceiptPageUseCase $useCase)
    {
        $response = $useCase->execute(new GetReceiptPageInput(
            shopId: (string) $request->attributes->get('shopId'),
            uid: $uid,
        ));

        return api()->success()->setData($response->toArray())->render();
    }
}
