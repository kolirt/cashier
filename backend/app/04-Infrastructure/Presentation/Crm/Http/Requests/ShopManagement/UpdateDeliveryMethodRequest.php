<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\UpdateDeliveryMethod\UpdateDeliveryMethodInput;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateDeliveryMethodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(DeliveryMethodType::class)],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): UpdateDeliveryMethodInput
    {
        return new UpdateDeliveryMethodInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('deliveryMethod'),
            name: $this->validated('name'),
            type: $this->validated('type'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
