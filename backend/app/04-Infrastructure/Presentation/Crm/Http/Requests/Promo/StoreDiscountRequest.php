<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\CreateDiscount\CreateDiscountInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreDiscountRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'region_id' => ['required', 'ulid'],
            'product_variation_id' => ['required', 'ulid'],
            'price' => ['required', 'integer', 'min:0'],
            'start_at' => ['sometimes', 'nullable', 'date'],
            'end_at' => ['sometimes', 'nullable', 'date', 'after:start_at'],
            'quantity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateDiscountInput
    {
        return new CreateDiscountInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            regionId: $this->validated('region_id'),
            productVariationId: $this->validated('product_variation_id'),
            price: (int) $this->validated('price'),
            startAt: $this->has('start_at') ? $this->validated('start_at') : null,
            endAt: $this->has('end_at') ? $this->validated('end_at') : null,
            quantity: $this->has('quantity') ? $this->validated('quantity') : null,
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
        );
    }
}
