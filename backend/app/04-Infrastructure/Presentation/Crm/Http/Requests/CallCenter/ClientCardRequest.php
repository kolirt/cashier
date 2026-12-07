<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\CallCenter;

use App\Application\Contexts\Crm\CallCenter\GetClientCard\GetClientCardInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class ClientCardRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shop_id' => ['required', 'string'],
            'phone' => ['required', 'string', 'max:32'],
        ];
    }

    public function toInput(): GetClientCardInput
    {
        return new GetClientCardInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            shopId: $this->validated('shop_id'),
            phone: $this->validated('phone'),
        );
    }
}
