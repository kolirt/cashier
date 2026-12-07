<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateShop\CreateShopInput;
use App\Domain\ShopManagement\Entities\Shop\Enums\ClientAuthMethod;
use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreShopRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ShopType::class)],
            // A web shop is a storefront: domain/languages are mandatory.
            // A Glovo shop is inbound-only: domain and client auth methods
            // are prohibited, languages are optional (default `uk`).
            'domain' => ['required_if:type,web', 'prohibited_if:type,glovo', 'nullable', 'string', 'max:255', Rule::unique('shops', 'domain')],
            'languages' => ['required_if:type,web', 'array', 'min:1'],
            'languages.*' => ['required', 'string', 'max:10'],
            'auth_methods' => ['sometimes', 'prohibited_if:type,glovo', 'array'],
            'auth_methods.*' => ['string', Rule::enum(ClientAuthMethod::class)],
            // Optional per-shop SMTP; not required for Glovo shops.
            'smtp_config' => ['sometimes', 'nullable', 'array'],
            'smtp_config.host' => ['required_with:smtp_config', 'string', 'max:255'],
            'smtp_config.port' => ['required_with:smtp_config', 'integer', 'min:1', 'max:65535'],
            'smtp_config.username' => ['sometimes', 'nullable', 'string', 'max:255'],
            'smtp_config.password' => ['sometimes', 'nullable', 'string', 'max:255'],
            'smtp_config.encryption' => ['sometimes', 'nullable', 'string', 'in:tls,ssl'],
            'smtp_config.from_address' => ['required_with:smtp_config', 'email', 'max:255'],
            'smtp_config.from_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateShopInput
    {
        return new CreateShopInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            name: $this->validated('name'),
            type: $this->validated('type'),
            domain: $this->validated('domain'),
            languages: array_values($this->validated('languages', ['uk'])),
            authMethods: array_values($this->validated('auth_methods', []) ?? []),
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
            smtpConfig: $this->validated('smtp_config'),
        );
    }
}
