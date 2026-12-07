<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal;

use App\Application\Contexts\Crm\Fiscal\ListCashRegisters\ListCashRegistersQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListCashRegistersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function toQuery(): ListCashRegistersQuery
    {
        return ListCashRegistersQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
