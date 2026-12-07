<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Fiscal;

use App\Application\Contexts\Crm\Fiscal\CreateReturnReceipt\CreateReturnReceiptInput;
use App\Application\Contexts\Crm\Fiscal\CreateReturnReceipt\CreateReturnReceiptUseCase;
use App\Application\Contexts\Crm\Fiscal\ListOrderReceipts\ListOrderReceiptsInput;
use App\Application\Contexts\Crm\Fiscal\ListOrderReceipts\ListOrderReceiptsUseCase;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class OrderReceiptController
{
    public function index(Request $request, string $order, ListOrderReceiptsUseCase $useCase)
    {
        $items = $useCase->execute(new ListOrderReceiptsInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            orderId: $order,
        ));

        return api()->success()->setData(['items' => $items])->render();
    }

    public function returnReceipt(Request $request, string $order, CreateReturnReceiptUseCase $useCase)
    {
        $response = $useCase->execute(new CreateReturnReceiptInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            orderId: $order,
        ));

        return api()->success(201)->setData($response->toArray())->render();
    }
}
