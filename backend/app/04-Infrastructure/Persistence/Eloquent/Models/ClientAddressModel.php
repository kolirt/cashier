<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\Ulid;
use LogicException;

class ClientAddressModel extends ModelWithUlid
{
    protected $table = 'client_addresses';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'client_id',
        'region_id',
        'city_id',
        'street',
        'house',
        'flat',
        'floor',
        'porch',
        'doorphone',
        'note',
        'lat',
        'lon',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'lat' => 'float',
        'lon' => 'float',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): object
    {
        // A read/write projection maintained by the storefront — it has no
        // domain entity in this bounded context yet.
        throw new LogicException('ClientAddressModel has no domain entity.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toReadArray(): array
    {
        return [
            'id' => Ulid::fromBinary($this->id)->getValueAsString(),
            'region_id' => is_null($this->region_id) ? null : Ulid::fromBinary($this->region_id)->getValueAsString(),
            'city_id' => is_null($this->city_id) ? null : Ulid::fromBinary($this->city_id)->getValueAsString(),
            'street' => $this->street,
            'house' => $this->house,
            'flat' => $this->flat,
            'floor' => $this->floor,
            'porch' => $this->porch,
            'doorphone' => $this->doorphone,
            'note' => $this->note,
            'lat' => $this->lat,
            'lon' => $this->lon,
            'is_default' => (bool) $this->is_default,
        ];
    }
}
