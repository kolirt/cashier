<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\CallCenter;

use App\Application\Contexts\Crm\CallCenter\PlaceOrder\PlaceOperatorOrderInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class PlaceOrderRequest extends FormRequest
{
    use ResolvesOperatorCartInput;

    public function rules(): array
    {
        return [
            'shop_id' => ['required', 'string'],
            'region_id' => ['sometimes', 'nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variation_id' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],

            'customer' => ['required', 'array'],
            'customer.phone' => ['required', 'string', 'max:32'],
            'customer.first_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'customer.email' => ['sometimes', 'nullable', 'email', 'max:255'],

            'payment_method_id' => ['required', 'string'],

            'delivery' => ['required', 'array'],
            'delivery.type' => ['required', 'string'],
            'delivery.date' => ['sometimes', 'nullable', 'string'],
            'delivery.time' => ['sometimes', 'nullable', 'string'],

            'address' => ['sometimes', 'array'],
            'address.city_id' => ['sometimes', 'nullable', 'string'],
            'address.street' => ['sometimes', 'nullable', 'string'],
            'address.house' => ['sometimes', 'nullable', 'string'],
            'address.flat' => ['sometimes', 'nullable', 'string'],
            'address.porch' => ['sometimes', 'nullable', 'string'],
            'address.code' => ['sometimes', 'nullable', 'string'],
            'address.floor' => ['sometimes', 'nullable', 'string'],
            'address.comment' => ['sometimes', 'nullable', 'string'],

            'lat' => ['sometimes', 'nullable', 'numeric'],
            'lng' => ['sometimes', 'nullable', 'numeric'],

            'manual' => ['sometimes', 'array'],
            'manual.sale' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'manual.personal_sale' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'manual.sale_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'manual.reason' => ['sometimes', 'nullable', 'string', 'max:255'],

            'promocode' => ['sometimes', 'nullable', 'string'],
            'client_id' => ['sometimes', 'nullable', 'string'],
            'need_receipt' => ['sometimes', 'boolean'],
            'person_count' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toInput(): PlaceOperatorOrderInput
    {
        return new PlaceOperatorOrderInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            shopId: $this->validated('shop_id'),
            regionId: $this->input('region_id'),
            items: $this->operatorItems($this->validated('items')),
            customerPhone: $this->input('customer.phone'),
            customerFirstName: $this->input('customer.first_name'),
            customerEmail: $this->input('customer.email'),
            paymentMethodId: $this->validated('payment_method_id'),
            deliveryType: $this->input('delivery.type'),
            manual: $this->operatorManual(),
            deliveryDate: $this->input('delivery.date'),
            deliveryTime: $this->input('delivery.time'),
            lat: is_null($this->input('lat')) ? null : (float) $this->input('lat'),
            lng: is_null($this->input('lng')) ? null : (float) $this->input('lng'),
            cityId: $this->input('address.city_id'),
            street: $this->input('address.street'),
            house: $this->input('address.house'),
            flat: $this->input('address.flat'),
            porch: $this->input('address.porch'),
            code: $this->input('address.code'),
            floor: $this->input('address.floor'),
            comment: $this->input('address.comment'),
            promocode: $this->input('promocode'),
            clientId: $this->input('client_id'),
            needReceipt: $this->boolean('need_receipt'),
            personCount: is_null($this->input('person_count')) ? 1 : (int) $this->input('person_count'),
        );
    }
}
