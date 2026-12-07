<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\CallCenter;

use App\Application\Contexts\Crm\CallCenter\CalcCart\CalcCartInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class CalcCartRequest extends FormRequest
{
    use ResolvesOperatorCartInput;

    public function rules(): array
    {
        return [
            'shop_id' => ['required', 'string'],
            'region_id' => ['sometimes', 'nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variation_id' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'manual' => ['sometimes', 'array'],
            'manual.sale' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'manual.personal_sale' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'manual.sale_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'manual.reason' => ['sometimes', 'nullable', 'string', 'max:255'],
            'promocode' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function toInput(): CalcCartInput
    {
        return new CalcCartInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            shopId: $this->validated('shop_id'),
            regionId: $this->input('region_id'),
            items: $this->operatorItems($this->validated('items')),
            manual: $this->operatorManual(),
            promocode: $this->input('promocode'),
        );
    }
}
