<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Catalog;

use App\Application\Contexts\Crm\Catalog\ListProductVariations\ListProductVariationsQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListProductVariationsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'product_id' => ['sometimes', 'nullable', 'ulid'],
            'region_id' => ['sometimes', 'nullable', 'ulid'],
            'shop_id' => ['sometimes', 'nullable', 'ulid'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function toQuery(): ListProductVariationsQuery
    {
        return ListProductVariationsQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
