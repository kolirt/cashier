<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\UpdateZone\UpdateZoneInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateZoneRequest extends FormRequest
{
    public function rules(): array
    {
        return [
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
        ];
    }

    public function toInput(): UpdateZoneInput
    {
        $freeDeliveryFrom = $this->validated('free_delivery_from');

        return new UpdateZoneInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('zone'),
            name: $this->validated('name'),
            color: $this->validated('color'),
            paths: $this->validated('paths', []),
            deliveryPrice: (int) $this->validated('delivery_price', 0),
            minOrderAmount: (int) $this->validated('min_order_amount', 0),
            freeDeliveryFrom: is_null($freeDeliveryFrom) ? null : (int) $freeDeliveryFrom,
        );
    }
}
