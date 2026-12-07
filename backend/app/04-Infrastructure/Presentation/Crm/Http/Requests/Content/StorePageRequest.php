<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Content;

use App\Application\Contexts\Crm\Content\CreatePage\CreatePageInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StorePageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shop_id' => ['required', 'ulid'],
            'key' => ['required', 'string', 'max:64'],
            'title' => ['required', 'array', 'min:1'],
            'title.*' => ['required', 'string', 'max:255'],
        ];
    }

    public function toInput(): CreatePageInput
    {
        return new CreatePageInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            shopId: $this->validated('shop_id'),
            key: $this->validated('key'),
            title: $this->validated('title'),
        );
    }
}
