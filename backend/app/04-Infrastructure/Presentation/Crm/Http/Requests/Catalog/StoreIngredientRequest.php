<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Catalog;

use App\Application\Contexts\Crm\Catalog\CreateIngredient\CreateIngredientInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreIngredientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'region_id' => ['required', 'ulid'],
            'frontpad_id' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'external_codes' => ['sometimes', 'nullable', 'array'],
            'external_codes.*' => ['string'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): CreateIngredientInput
    {
        return new CreateIngredientInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            regionId: $this->validated('region_id'),
            frontpadId: $this->has('frontpad_id') ? $this->validated('frontpad_id') : null,
            externalCodes: $this->has('external_codes') ? $this->validated('external_codes') : null,
            name: $this->validated('name'),
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
