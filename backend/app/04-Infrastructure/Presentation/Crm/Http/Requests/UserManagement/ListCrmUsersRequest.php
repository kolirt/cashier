<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement;

use App\Application\Contexts\Crm\UserManagement\ListCrmUsers\ListCrmUsersQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListCrmUsersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function toQuery(): ListCrmUsersQuery
    {
        return ListCrmUsersQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
