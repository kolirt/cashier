<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\UpdatePromocode\UpdatePromocodeInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdatePromocodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64'],
            'type' => ['required', 'string', 'in:free_delivery,order_discount,product_discount,category_discount'],
            'percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'can_used_with_promotions' => ['sometimes', 'boolean'],
            'is_used_once' => ['sometimes', 'boolean'],
            'is_personal' => ['sometimes', 'boolean'],
            'first_order_only' => ['sometimes', 'boolean'],
            'min_order_amount' => ['nullable', 'integer', 'min:0'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1'],
            'started_at' => ['nullable', 'date'],
            'expired_at' => ['nullable', 'date', 'after:started_at'],
            'product_ids' => ['sometimes', 'array'],
            'product_ids.*' => ['ulid'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['ulid'],
        ];
    }

    public function toInput(): UpdatePromocodeInput
    {
        return new UpdatePromocodeInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('promocode'),
            code: $this->validated('code'),
            type: $this->validated('type'),
            percent: $this->validated('percent'),
            amount: $this->validated('amount'),
            canUsedWithPromotions: $this->missing('can_used_with_promotions') ? false : $this->boolean('can_used_with_promotions'),
            isUsedOnce: $this->missing('is_used_once') ? false : $this->boolean('is_used_once'),
            isPersonal: $this->missing('is_personal') ? false : $this->boolean('is_personal'),
            firstOrderOnly: $this->missing('first_order_only') ? false : $this->boolean('first_order_only'),
            minOrderAmount: $this->validated('min_order_amount'),
            maxDiscount: $this->validated('max_discount'),
            limit: $this->validated('limit'),
            startedAt: $this->validated('started_at'),
            expiredAt: $this->validated('expired_at'),
            productIds: $this->has('product_ids') ? $this->validated('product_ids') : [],
            categoryIds: $this->has('category_ids') ? $this->validated('category_ids') : [],
        );
    }
}
