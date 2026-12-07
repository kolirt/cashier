<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal;

use App\Application\Contexts\Crm\Fiscal\ListFiscalConditions\ListFiscalConditionsQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListFiscalConditionsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'shop_id' => ['sometimes', 'nullable', 'ulid'],
        ];
    }

    public function toQuery(): ListFiscalConditionsQuery
    {
        return ListFiscalConditionsQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
