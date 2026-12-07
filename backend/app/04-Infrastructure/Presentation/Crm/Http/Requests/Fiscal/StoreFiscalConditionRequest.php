<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal;

use App\Application\Contexts\Crm\Fiscal\CreateFiscalCondition\CreateFiscalConditionInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreFiscalConditionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shop_id' => ['required', 'ulid'],
            'payment_type' => ['required', 'string', 'max:100'],
            'frontpad_status' => ['required', 'string', 'max:100'],
            'only_if_need_client' => ['sometimes', 'boolean'],
            'cash_register_id' => ['required', 'ulid'],
        ];
    }

    public function toInput(): CreateFiscalConditionInput
    {
        return new CreateFiscalConditionInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            shopId: (string) $this->validated('shop_id'),
            paymentType: (string) $this->validated('payment_type'),
            frontpadStatus: (string) $this->validated('frontpad_status'),
            onlyIfNeedClient: $this->boolean('only_if_need_client'),
            cashRegisterId: (string) $this->validated('cash_register_id'),
        );
    }
}
