<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\UpdateKitchen\UpdateKitchenInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateKitchenRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'frontpad_affiliate' => ['nullable', 'integer', 'min:0'],
            'frontpad_point' => ['nullable', 'integer', 'min:0'],
            'glovo_store_id' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'required_with:lon', 'numeric', 'between:-90,90'],
            'lon' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
        ];
    }

    public function toInput(): UpdateKitchenInput
    {
        $frontpadAffiliate = $this->validated('frontpad_affiliate');
        $frontpadPoint = $this->validated('frontpad_point');
        $lat = $this->validated('lat');
        $lon = $this->validated('lon');

        return new UpdateKitchenInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('kitchen'),
            name: $this->validated('name'),
            frontpadAffiliate: is_null($frontpadAffiliate) ? null : (int) $frontpadAffiliate,
            frontpadPoint: is_null($frontpadPoint) ? null : (int) $frontpadPoint,
            glovoStoreId: $this->validated('glovo_store_id'),
            address: $this->validated('address'),
            lat: is_null($lat) ? null : (float) $lat,
            lon: is_null($lon) ? null : (float) $lon,
        );
    }
}
