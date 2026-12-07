<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal;

use App\Application\Contexts\Crm\Fiscal\UpdateCashRegister\UpdateCashRegisterInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCashRegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'is_production' => ['required', 'boolean'],
            'enable_cash' => ['required', 'boolean'],
            'enable_email_notification' => ['required', 'boolean'],
            'enable_sms_notification' => ['required', 'boolean'],
            'shop_id' => ['present', 'nullable', 'ulid'],
            'is_active' => ['required', 'boolean'],

            // Secrets: send to replace, omit to keep the stored value.
            'checkbox_config' => ['sometimes', 'nullable', 'array'],
            'checkbox_config.login' => ['required_with:checkbox_config', 'string'],
            'checkbox_config.password' => ['required_with:checkbox_config', 'string'],
            'checkbox_config.license_key' => ['required_with:checkbox_config', 'string'],

            'privat24_config' => ['sometimes', 'nullable', 'array'],
            'privat24_config.token' => ['required_with:privat24_config', 'string'],
            'privat24_config.proxy' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function toInput(): UpdateCashRegisterInput
    {
        return new UpdateCashRegisterInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: (string) $this->route('cashRegister'),
            name: (string) $this->validated('name'),
            isProduction: $this->boolean('is_production'),
            enableCash: $this->boolean('enable_cash'),
            enableEmailNotification: $this->boolean('enable_email_notification'),
            enableSmsNotification: $this->boolean('enable_sms_notification'),
            shopId: $this->validated('shop_id'),
            isActive: $this->boolean('is_active'),
            hasCheckboxConfig: $this->filled('checkbox_config'),
            checkboxConfig: $this->filled('checkbox_config') ? $this->validated('checkbox_config') : null,
            hasPrivat24Config: $this->has('privat24_config'),
            privat24Config: $this->filled('privat24_config') ? $this->validated('privat24_config') : null,
        );
    }
}
