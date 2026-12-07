<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement;

use App\Application\Contexts\Crm\UserManagement\CreateCrmUser\CreateCrmUserInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreCrmUserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'softphone_login' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function toInput(): CreateCrmUserInput
    {
        return new CreateCrmUserInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            name: $this->validated('name'),
            email: $this->validated('email'),
            password: $this->validated('password'),
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
            softphoneLogin: $this->filled('softphone_login') ? $this->validated('softphone_login') : null,
        );
    }
}
