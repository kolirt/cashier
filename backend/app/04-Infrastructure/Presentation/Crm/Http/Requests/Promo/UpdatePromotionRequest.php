<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\UpdatePromotion\UpdatePromotionInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdatePromotionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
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
        ];
    }

    public function toInput(): UpdatePromotionInput
    {
        return new UpdatePromotionInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('promotion'),
            name: $this->validated('name'),
            nth: (int) $this->validated('nth'),
            percent: (int) $this->validated('percent'),
            categoryIds: $this->has('category_ids') ? $this->validated('category_ids') : [],
            schedule: $this->has('schedule') ? $this->validated('schedule') : null,
            groupKey: $this->has('group_key') ? $this->validated('group_key') : null,
        );
    }
}
