<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\CreatePromotion\CreatePromotionInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StorePromotionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'region_id' => ['required', 'ulid'],
            'name' => ['required', 'array', 'min:1'],
            'name.*' => ['required', 'string', 'max:255'],
            'nth' => ['required', 'integer', 'min:2'],
            'percent' => ['required', 'integer', 'min:1', 'max:100'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['ulid'],
            'schedule' => ['sometimes', 'nullable', 'array'],
            'schedule.*' => ['array'],
            'schedule.*.*.from' => ['required', 'string', 'date_format:H:i'],
            'schedule.*.*.to' => ['required', 'string', 'date_format:H:i'],
            'group_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(): CreatePromotionInput
    {
        return new CreatePromotionInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            regionId: $this->validated('region_id'),
            name: $this->validated('name'),
            nth: (int) $this->validated('nth'),
            percent: (int) $this->validated('percent'),
            categoryIds: $this->has('category_ids') ? $this->validated('category_ids') : [],
            schedule: $this->has('schedule') ? $this->validated('schedule') : null,
            groupKey: $this->has('group_key') ? $this->validated('group_key') : null,
            isActive: $this->missing('is_active') ? true : $this->boolean('is_active'),
        );
    }
}
