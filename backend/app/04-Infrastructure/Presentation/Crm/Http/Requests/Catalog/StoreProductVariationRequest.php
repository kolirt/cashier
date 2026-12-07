<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateProductVariation\CreateProductVariationInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreProductVariationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'ulid'],
            'price' => ['required', 'integer', 'min:0'],
            'frontpad_id' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'external_codes' => ['sometimes', 'nullable', 'array'],
            'external_codes.*' => ['string'],
            'weight' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'quantity' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateProductVariationInput
    {
        return new CreateProductVariationInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            productId: $this->validated('product_id'),
            frontpadId: $this->has('frontpad_id') ? $this->validated('frontpad_id') : null,
            externalCodes: $this->has('external_codes') ? $this->validated('external_codes') : null,
            price: (int) $this->validated('price'),
            weight: $this->has('weight') ? $this->validated('weight') : null,
            quantity: $this->has('quantity') ? $this->validated('quantity') : null,
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
