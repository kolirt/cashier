<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\UpdateDiscount\UpdateDiscountInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateDiscountRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'price' => ['required', 'integer', 'min:0'],
            'start_at' => ['sometimes', 'nullable', 'date'],
            'end_at' => ['sometimes', 'nullable', 'date', 'after:start_at'],
            'quantity' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function toInput(): UpdateDiscountInput
    {
        return new UpdateDiscountInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('discount'),
            price: (int) $this->validated('price'),
            startAt: $this->has('start_at') ? $this->validated('start_at') : null,
            endAt: $this->has('end_at') ? $this->validated('end_at') : null,
            quantity: $this->has('quantity') ? $this->validated('quantity') : null,
        );
    }
}
