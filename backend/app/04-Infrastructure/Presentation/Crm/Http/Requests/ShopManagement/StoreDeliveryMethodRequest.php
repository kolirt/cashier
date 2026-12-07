<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateDeliveryMethod\CreateDeliveryMethodInput;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreDeliveryMethodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'region_id' => ['required', 'ulid'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(DeliveryMethodType::class)],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): CreateDeliveryMethodInput
    {
        return new CreateDeliveryMethodInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            regionId: $this->validated('region_id'),
            name: $this->validated('name'),
            type: $this->validated('type'),
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
