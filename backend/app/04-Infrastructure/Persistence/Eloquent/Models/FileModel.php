<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Infrastructure\Persistence\Eloquent\Core\Traits\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use Kolirt\MasterModel\Traits\MasterModel;

/**
 * Polymorphic file storage record. Infrastructure-only — files have no
 * domain entity (mirrors the arcbase/medis approach): the `src` attribute
 * holds a `disk:path` reference managed by kolirt/laravel-master-model,
 * which stores the UploadedFile on save() and removes it on delete().
 */
class FileModel extends Model
{
    use BaseModel;
    use MasterModel;

    public $incrementing = false;

    protected $table = 'files';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    protected $fillable = [
        'src',
        'size',
        'mime_type',
        'extension',
        'name',
        'alt',
        'fileable_id',
        'fileable_type',
        'index',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    protected string $upload_model_folder = 'files';

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function fileable(): MorphTo
    {
        return $this->morphTo();
    }
}
