<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\UpdateCity\UpdateCityInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCityRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): UpdateCityInput
    {
        return new UpdateCityInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('city'),
            name: $this->validated('name'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
