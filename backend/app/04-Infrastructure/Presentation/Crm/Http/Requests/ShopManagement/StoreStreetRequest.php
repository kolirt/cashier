<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateStreet\CreateStreetInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreStreetRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'city_id' => ['required', 'ulid'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateStreetInput
    {
        return new CreateStreetInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            cityId: $this->validated('city_id'),
            name: $this->validated('name'),
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
        );
    }
}
