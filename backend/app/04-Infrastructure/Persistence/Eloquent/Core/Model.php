<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Core;

use App\Infrastructure\Persistence\Eloquent\Core\Traits\BaseModel as BaseModelTrait;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Kolirt\MasterModel\Traits\MasterModel;

abstract class Model extends EloquentModel
{
    use BaseModelTrait;
    use MasterModel;

    public $timestamps = false;

    abstract public function toEntity(): object;
}
