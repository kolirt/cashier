<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateZone\CreateZoneInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreZoneRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kitchen_id' => ['required', 'ulid'],
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-f]{6}$/i'],
            'paths' => ['sometimes', 'array'],
            'paths.*' => ['array', 'min:3'],
            'paths.*.*' => ['array:lat,lng'],
            'paths.*.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'paths.*.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'delivery_price' => ['sometimes', 'integer', 'min:0'],
            'min_order_amount' => ['sometimes', 'integer', 'min:0'],
            'free_delivery_from' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateZoneInput
    {
        $freeDeliveryFrom = $this->validated('free_delivery_from');

        return new CreateZoneInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            kitchenId: $this->validated('kitchen_id'),
            name: $this->validated('name'),
            color: $this->validated('color'),
            paths: $this->validated('paths', []),
            deliveryPrice: (int) $this->validated('delivery_price', 0),
            minOrderAmount: (int) $this->validated('min_order_amount', 0),
            freeDeliveryFrom: is_null($freeDeliveryFrom) ? null : (int) $freeDeliveryFrom,
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
        );
    }
}
