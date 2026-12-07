<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators;

use App\Application\Contexts\Crm\Aggregators\UpdateShopSetting\UpdateShopAggregatorSettingInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateShopAggregatorSettingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'delivery_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'surcharge_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'service_fee_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'default_product_code' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    public function toInput(string $shopId): UpdateShopAggregatorSettingInput
    {
        return new UpdateShopAggregatorSettingInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            shopId: $shopId,
            deliveryCode: $this->has('delivery_code') ? $this->validated('delivery_code') : null,
            surchargeCode: $this->has('surcharge_code') ? $this->validated('surcharge_code') : null,
            serviceFeeCode: $this->has('service_fee_code') ? $this->validated('service_fee_code') : null,
            defaultProductCode: $this->has('default_product_code') ? $this->validated('default_product_code') : null,
        );
    }
}
