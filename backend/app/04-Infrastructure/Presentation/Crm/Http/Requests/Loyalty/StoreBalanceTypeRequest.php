<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Loyalty;

use App\Application\Contexts\Crm\Loyalty\CreateBalanceType\CreateBalanceTypeInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBalanceTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'region_id' => ['required', 'ulid'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:64'],
            'order_reward_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'withdraw_rate' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreateBalanceTypeInput
    {
        return new CreateBalanceTypeInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            regionId: $this->validated('region_id'),
            name: $this->validated('name'),
            code: $this->validated('code'),
            orderRewardPercent: (int) $this->validated('order_reward_percent'),
            withdrawRate: (int) $this->validated('withdraw_rate', 1),
            isActive: $this->missing('is_active') ? false : $this->boolean('is_active'),
        );
    }
}
