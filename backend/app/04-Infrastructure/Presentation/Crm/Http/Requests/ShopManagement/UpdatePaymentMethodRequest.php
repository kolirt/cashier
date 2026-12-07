<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\UpdatePaymentMethod\UpdatePaymentMethodInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePaymentMethodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['cash', 'card_on_site', 'wayforpay'])],
            'checkbox_payment_type' => ['required', 'string', 'max:50'],
            'wayforpay_config' => ['nullable', 'array'],
            'wayforpay_config.merchant_account' => ['required_if:type,wayforpay', 'string'],
            // Write-only секрет: при оновленні можна не передавати — тоді
            // зберігається вже сконфігурований (злиття у use case).
            'wayforpay_config.merchant_secret' => ['nullable', 'string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): UpdatePaymentMethodInput
    {
        return new UpdatePaymentMethodInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('paymentMethod'),
            name: $this->validated('name'),
            type: $this->validated('type'),
            checkboxPaymentType: $this->validated('checkbox_payment_type'),
            wayforpayConfig: $this->validated('wayforpay_config'),
            sortOrder: (int) $this->validated('sort_order', 0),
        );
    }
}
