<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Catalog;

use App\Application\Contexts\Crm\Catalog\UpdateProduct\UpdateProductInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'array'],
            'description.*' => ['string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'image' => ['sometimes', 'nullable', 'image', 'max:5120'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['ulid'],
            'ingredient_ids' => ['sometimes', 'array'],
            'ingredient_ids.*' => ['ulid'],
            'option_ids' => ['sometimes', 'array'],
            'option_ids.*' => ['ulid'],
        ];
    }

    public function toInput(): UpdateProductInput
    {
        return new UpdateProductInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('product'),
            categoryId: $this->has('category_id') ? $this->validated('category_id') : null,
            name: $this->validated('name'),
            description: $this->has('description') ? $this->validated('description') : null,
            sortOrder: (int) $this->validated('sort_order', 0),
            tagIds: $this->validated('tag_ids', []),
            ingredientIds: $this->validated('ingredient_ids', []),
            optionIds: $this->validated('option_ids', []),
        );
    }
}
