<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Orders;

use App\Application\Contexts\Crm\Orders\ListOrders\ListOrdersQuery;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListOrdersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'shop_id' => ['sometimes', 'nullable', 'ulid'],
            'status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'payment_status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function toQuery(): ListOrdersQuery
    {
        return ListOrdersQuery::fromArray([
            ...$this->validated(),
            'actingUserId' => Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
        ]);
    }
}
