<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators;

use App\Application\Contexts\Crm\Aggregators\CreateMapping\CreateAggregatorMappingInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreAggregatorMappingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'aggregator' => ['required', 'string', 'in:glovo,bolt'],
            'shop_id' => ['required', 'ulid'],
            'external_code' => ['required', 'string', 'max:255'],
            'product_variation_id' => ['sometimes', 'nullable', 'ulid'],
            'frontpad_code' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    public function toInput(): CreateAggregatorMappingInput
    {
        return new CreateAggregatorMappingInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            aggregator: $this->validated('aggregator'),
            shopId: $this->validated('shop_id'),
            externalCode: $this->validated('external_code'),
            productVariationId: $this->has('product_variation_id') ? $this->validated('product_variation_id') : null,
            frontpadCode: $this->has('frontpad_code') ? $this->validated('frontpad_code') : null,
        );
    }
}
