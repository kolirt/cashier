<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Auth;

use App\Application\Contexts\Crm\Auth\Login\LoginInput;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function toInput(): LoginInput
    {
        return new LoginInput(
            email: $this->validated('email'),
            password: $this->validated('password'),
        );
    }
}
