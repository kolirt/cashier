<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Core\Traits;

trait BaseModel
{
    public static function table(): string
    {
        return (new static)->getTable();
    }

    public static function foreignKey(): string
    {
        return str_replace('_model_', '_', (new static)->getForeignKey());
    }
}
