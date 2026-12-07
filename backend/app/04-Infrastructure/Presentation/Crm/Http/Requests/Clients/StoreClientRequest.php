<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Clients;

use App\Application\Contexts\Crm\Clients\CreateClient\CreateClientInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreClientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shop_id' => ['required', 'ulid'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            // A back-office client needs at least one identifier.
            'phone' => ['required_without:email', 'nullable', 'string', 'max:32'],
            'email' => ['required_without:phone', 'nullable', 'email', 'max:255'],
            'birth_date' => ['sometimes', 'nullable', 'date'],
            'note' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateClientInput
    {
        return new CreateClientInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            shopId: $this->validated('shop_id'),
            name: $this->validated('name'),
            phone: $this->validated('phone'),
            email: $this->validated('email'),
            birthDate: $this->validated('birth_date'),
            note: $this->validated('note'),
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
        );
    }
}
