<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Catalog;

use App\Application\Contexts\Crm\Catalog\UpdateIngredient\UpdateIngredientInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateIngredientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'frontpad_id' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'external_codes' => ['sometimes', 'nullable', 'array'],
            'external_codes.*' => ['string'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): UpdateIngredientInput
    {
        return new UpdateIngredientInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('ingredient'),
            frontpadId: $this->has('frontpad_id') ? $this->validated('frontpad_id') : null,
            externalCodes: $this->has('external_codes') ? $this->validated('external_codes') : null,
            name: $this->validated('name'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
