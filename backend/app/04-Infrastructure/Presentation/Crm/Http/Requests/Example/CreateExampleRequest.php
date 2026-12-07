<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Example;

use App\Application\Contexts\Crm\Example\CreateExample\CreateExampleInput;
use Illuminate\Foundation\Http\FormRequest;

final class CreateExampleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function toInput(): CreateExampleInput
    {
        return new CreateExampleInput(
            name: $this->validated('name'),
        );
    }
}
