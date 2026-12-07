<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Http\Controllers;

use App\Application\Contexts\Web\Checkout\CheckoutBonusWithdraw;
use App\Application\Contexts\Web\Checkout\CheckoutInput;
use App\Application\Contexts\Web\Checkout\CheckoutPosition;
use App\Application\Contexts\Web\Checkout\CheckoutUseCase;
use App\Application\Contexts\Web\Orders\GetOrder\GetOrderUseCase;
use App\Application\Contexts\Web\Orders\ListMyOrders\ListMyOrdersUseCase;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final readonly class OrderController
{
    public function checkout(Request $request, CheckoutUseCase $useCase)
    {
        $data = $request->validate([
            'positions' => ['required', 'array', 'min:1'],
            'positions.*.variation_id' => ['required', 'string'],
            'positions.*.quantity' => ['required', 'integer', 'min:1'],
            'positions.*.include' => ['nullable', 'array'],
            'positions.*.exclude' => ['nullable', 'array'],
            'delivery_type' => ['required', 'string'],
            'payment_method_id' => ['required', 'string'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'promocode' => ['nullable', 'string'],
            'certificate_code' => ['nullable', 'string'],
            'bonus_withdraw' => ['nullable', 'array'],
            'bonus_withdraw.*.balance_type_id' => ['required_with:bonus_withdraw', 'string'],
            'bonus_withdraw.*.amount' => ['required_with:bonus_withdraw', 'integer', 'min:1'],
            'customer_phone' => ['nullable', 'string'],
            'customer_first_name' => ['nullable', 'string'],
            'customer_email' => ['nullable', 'email'],
            'person_count' => ['nullable', 'integer', 'min:1'],
        ]);

        $clientGuard = Auth::guard('client');
        $clientId = $clientGuard->check()
            ? Ulid::fromBinary($clientGuard->user()->getKey())->getValueAsString()
            : null;

        $positions = array_map(
            static fn (array $position) => new CheckoutPosition(
                variationId: (string) $position['variation_id'],
                quantity: (int) $position['quantity'],
                include: array_map('strval', $position['include'] ?? []),
                exclude: array_map('strval', $position['exclude'] ?? []),
            ),
            $data['positions'],
        );

        $bonusWithdraw = array_map(
            static fn (array $withdraw) => new CheckoutBonusWithdraw(
                balanceTypeId: (string) $withdraw['balance_type_id'],
                amount: (int) $withdraw['amount'],
            ),
            $data['bonus_withdraw'] ?? [],
        );

        $response = $useCase->execute(new CheckoutInput(
            shopId: $request->attributes->get('shopId'),
            positions: $positions,
            deliveryType: (string) $data['delivery_type'],
            paymentMethodId: (string) $data['payment_method_id'],
            clientId: $clientId,
            customerPhone: $request->input('customer_phone'),
            customerFirstName: $request->input('customer_first_name'),
            customerEmail: $request->input('customer_email'),
            lat: $request->has('lat') ? (float) $request->input('lat') : null,
            lng: $request->has('lng') ? (float) $request->input('lng') : null,
            cityId: $request->input('city_id'),
            street: $request->input('street'),
            house: $request->input('house'),
            flat: $request->input('flat'),
            porch: $request->input('porch'),
            code: $request->input('code'),
            floor: $request->input('floor'),
            comment: $request->input('comment'),
            deliveryDate: $request->input('delivery_date'),
            deliveryTime: $request->input('delivery_time'),
            promocode: $request->input('promocode'),
            certificateCode: $request->input('certificate_code'),
            bonusWithdraw: $bonusWithdraw,
            needReceipt: (bool) $request->boolean('need_receipt'),
            autoConfirm: (bool) $request->boolean('auto_confirm'),
            personCount: (int) ($data['person_count'] ?? 1),
        ));

        return api()->success(201)->setData($response->toArray())->render();
    }

    public function index(Request $request, ListMyOrdersUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute(
                $this->clientId($request),
                max(1, (int) $request->input('page', 1)),
                min(100, max(1, (int) $request->input('perPage', 15))),
            ))
            ->render();
    }

    public function show(Request $request, string $order, GetOrderUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($order, $this->clientId($request))->toArray())
            ->render();
    }

    private function clientId(Request $request): string
    {
        return Ulid::fromBinary($request->user()->getKey())->getValueAsString();
    }
}
