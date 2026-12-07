<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators;

use App\Application\Contexts\Crm\Aggregators\ListMappings\ListAggregatorMappingsInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ListAggregatorMappingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'aggregator' => ['required', 'string', 'in:glovo,bolt'],
            'shop_id' => ['required', 'ulid'],
        ];
    }

    public function toInput(): ListAggregatorMappingsInput
    {
        return new ListAggregatorMappingsInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            aggregator: $this->validated('aggregator'),
            shopId: $this->validated('shop_id'),
        );
    }
}
