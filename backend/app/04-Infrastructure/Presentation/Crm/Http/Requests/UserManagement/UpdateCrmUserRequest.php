<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement;

use App\Application\Contexts\Crm\UserManagement\UpdateCrmUser\UpdateCrmUserInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateCrmUserRequest extends FormRequest
{
    public function rules(): array
    {
        $id = Ulid::fromString((string) $this->route('user'))->getValueAsBinary();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'softphone_login' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function toInput(): UpdateCrmUserInput
    {
        return new UpdateCrmUserInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: (string) $this->route('user'),
            name: $this->validated('name'),
            email: $this->validated('email'),
            password: $this->filled('password') ? $this->validated('password') : null,
            softphoneLoginProvided: $this->has('softphone_login'),
            softphoneLogin: $this->filled('softphone_login') ? $this->validated('softphone_login') : null,
        );
    }
}
