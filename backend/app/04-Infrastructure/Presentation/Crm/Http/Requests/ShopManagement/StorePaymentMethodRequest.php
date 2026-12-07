<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreatePaymentMethod\CreatePaymentMethodInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StorePaymentMethodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'region_id' => ['required', 'ulid'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['cash', 'card_on_site', 'wayforpay'])],
            'checkbox_payment_type' => ['required', 'string', 'max:50'],
            'wayforpay_config' => ['nullable', 'array'],
            'wayforpay_config.merchant_account' => ['required_if:type,wayforpay', 'string'],
            'wayforpay_config.merchant_secret' => ['required_if:type,wayforpay', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): CreatePaymentMethodInput
    {
        return new CreatePaymentMethodInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            regionId: $this->validated('region_id'),
            name: $this->validated('name'),
            type: $this->validated('type'),
            checkboxPaymentType: $this->validated('checkbox_payment_type'),
            wayforpayConfig: $this->validated('wayforpay_config'),
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
