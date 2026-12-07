<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators;

use App\Application\Contexts\Crm\Aggregators\UpdateMapping\UpdateAggregatorMappingInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateAggregatorMappingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_variation_id' => ['sometimes', 'nullable', 'ulid'],
            'frontpad_code' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    public function toInput(string $id): UpdateAggregatorMappingInput
    {
        return new UpdateAggregatorMappingInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $id,
            productVariationId: $this->has('product_variation_id') ? $this->validated('product_variation_id') : null,
            frontpadCode: $this->has('frontpad_code') ? $this->validated('frontpad_code') : null,
        );
    }
}
