<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal;

use App\Application\Contexts\Crm\Fiscal\CreateCashRegister\CreateCashRegisterInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreCashRegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'is_production' => ['sometimes', 'boolean'],
            'enable_cash' => ['sometimes', 'boolean'],
            'enable_email_notification' => ['sometimes', 'boolean'],
            'enable_sms_notification' => ['sometimes', 'boolean'],
            'shop_id' => ['sometimes', 'nullable', 'ulid'],
            'is_active' => ['sometimes', 'boolean'],

            'checkbox_config' => ['sometimes', 'nullable', 'array'],
            'checkbox_config.login' => ['required_with:checkbox_config', 'string'],
            'checkbox_config.password' => ['required_with:checkbox_config', 'string'],
            'checkbox_config.license_key' => ['required_with:checkbox_config', 'string'],

            'privat24_config' => ['sometimes', 'nullable', 'array'],
            'privat24_config.token' => ['required_with:privat24_config', 'string'],
            'privat24_config.proxy' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function toInput(): CreateCashRegisterInput
    {
        return new CreateCashRegisterInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            name: (string) $this->validated('name'),
            checkboxConfig: $this->filled('checkbox_config') ? $this->validated('checkbox_config') : null,
            isProduction: $this->boolean('is_production'),
            enableCash: $this->boolean('enable_cash'),
            enableEmailNotification: $this->has('enable_email_notification') ? $this->boolean('enable_email_notification') : true,
            enableSmsNotification: $this->has('enable_sms_notification') ? $this->boolean('enable_sms_notification') : true,
            privat24Config: $this->filled('privat24_config') ? $this->validated('privat24_config') : null,
            shopId: $this->has('shop_id') ? $this->validated('shop_id') : null,
            isActive: $this->has('is_active') ? $this->boolean('is_active') : true,
        );
    }
}
