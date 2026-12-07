<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\ListKitchens\ListKitchensQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListKitchensRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'region_id' => ['sometimes', 'nullable', 'ulid'],
            'shop_id' => ['sometimes', 'nullable', 'ulid'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function toQuery(): ListKitchensQuery
    {
        return ListKitchensQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
