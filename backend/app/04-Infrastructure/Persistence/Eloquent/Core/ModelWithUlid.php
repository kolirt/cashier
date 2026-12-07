<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Core;

use App\Shared\ValueObjects\Ulid;

abstract class ModelWithUlid extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected static function booted()
    {
        parent::boot();

        parent::creating(function (self $model) {
            if (empty($model->id)) {
                $model->id = Ulid::generate()->getValueAsBinary();
            }
        });
    }
}
