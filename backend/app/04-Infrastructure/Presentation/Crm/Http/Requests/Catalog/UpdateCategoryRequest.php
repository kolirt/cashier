<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Catalog;

use App\Application\Contexts\Crm\Catalog\UpdateCategory\UpdateCategoryInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'image' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ];
    }

    public function toInput(): UpdateCategoryInput
    {
        return new UpdateCategoryInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('category'),
            name: $this->validated('name'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
