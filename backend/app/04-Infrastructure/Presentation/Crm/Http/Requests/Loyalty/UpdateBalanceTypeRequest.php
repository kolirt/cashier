<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Loyalty;

use App\Application\Contexts\Crm\Loyalty\UpdateBalanceType\UpdateBalanceTypeInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateBalanceTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'code' => ['sometimes', 'string', 'max:64'],
            'order_reward_percent' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'withdraw_rate' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toInput(): UpdateBalanceTypeInput
    {
        return new UpdateBalanceTypeInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('balanceType'),
            hasName: $this->has('name'),
            name: $this->has('name') ? $this->validated('name') : null,
            hasCode: $this->has('code'),
            code: $this->has('code') ? $this->validated('code') : null,
            hasOrderRewardPercent: $this->has('order_reward_percent'),
            orderRewardPercent: $this->has('order_reward_percent') ? (int) $this->validated('order_reward_percent') : null,
            hasWithdrawRate: $this->has('withdraw_rate'),
            withdrawRate: $this->has('withdraw_rate') ? (int) $this->validated('withdraw_rate') : null,
        );
    }
}
