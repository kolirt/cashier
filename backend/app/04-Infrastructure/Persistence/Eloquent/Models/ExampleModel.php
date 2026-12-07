<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Example\Entities\Example\Example;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleId;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleName;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;

class ExampleModel extends ModelWithUlid
{
    protected $table = 'examples';

    protected $fillable = [
        'id',
        'name',
        'updated_at',
        'created_at',
    ];

    protected $casts = [
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Example
    {
        return new Example(
            id: ExampleId::fromBinary($this->id),
            name: ExampleName::fromString($this->name),
            updatedAt: $this->updated_at,
            createdAt: $this->created_at,
        );
    }
}
