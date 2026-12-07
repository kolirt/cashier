<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Content;

use App\Application\Contexts\Crm\Content\UpdatePage\UpdatePageInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdatePageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'array', 'min:1'],
            'title.*' => ['required', 'string', 'max:255'],

            'additions' => ['sometimes', 'array'],
            'additions.*.id' => ['required', 'ulid'],
            // The nested shape of object_data/array_data is schema-driven per
            // block and validated by PageDataValidator, not here.
            'additions.*.object_data' => ['sometimes', 'nullable', 'array'],
            'additions.*.array_data' => ['sometimes', 'nullable', 'array'],
        ];
    }

    public function toInput(): UpdatePageInput
    {
        return new UpdatePageInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('page'),
            title: $this->has('title') ? $this->validated('title') : null,
            additions: $this->has('additions') ? $this->validated('additions') : [],
        );
    }
}
