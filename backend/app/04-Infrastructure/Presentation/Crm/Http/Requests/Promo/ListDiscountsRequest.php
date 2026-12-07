<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\ListDiscounts\ListDiscountsQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListDiscountsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'region_id' => ['sometimes', 'nullable', 'ulid'],
            'shop_id' => ['sometimes', 'nullable', 'ulid'],
            'product_variation_id' => ['sometimes', 'nullable', 'ulid'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function toQuery(): ListDiscountsQuery
    {
        return ListDiscountsQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
