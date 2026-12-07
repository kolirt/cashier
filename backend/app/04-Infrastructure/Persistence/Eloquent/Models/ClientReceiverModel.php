<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\Ulid;
use LogicException;

class ClientReceiverModel extends ModelWithUlid
{
    protected $table = 'client_receivers';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'client_id',
        'first_name',
        'last_name',
        'father_name',
        'phone',
        'email',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): object
    {
        throw new LogicException('ClientReceiverModel has no domain entity.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toReadArray(): array
    {
        return [
            'id' => Ulid::fromBinary($this->id)->getValueAsString(),
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'father_name' => $this->father_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_default' => (bool) $this->is_default,
        ];
    }
}
