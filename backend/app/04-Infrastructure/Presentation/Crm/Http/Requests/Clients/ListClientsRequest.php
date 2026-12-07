<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Clients;

use App\Application\Contexts\Crm\Clients\ListClients\ListClientsQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListClientsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'shop_id' => ['sometimes', 'nullable', 'ulid'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function toQuery(): ListClientsQuery
    {
        return ListClientsQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
