<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Clients;

use App\Application\Contexts\Crm\Clients\UpdateClient\UpdateClientInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateClientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'birth_date' => ['sometimes', 'nullable', 'date'],
            'note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function toInput(): UpdateClientInput
    {
        return new UpdateClientInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('client'),
            hasName: $this->has('name'),
            name: $this->has('name') ? $this->validated('name') : null,
            hasPhone: $this->has('phone'),
            phone: $this->has('phone') ? $this->validated('phone') : null,
            hasEmail: $this->has('email'),
            email: $this->has('email') ? $this->validated('email') : null,
            hasBirthDate: $this->has('birth_date'),
            birthDate: $this->has('birth_date') ? $this->validated('birth_date') : null,
            hasNote: $this->has('note'),
            note: $this->has('note') ? $this->validated('note') : null,
        );
    }
}
