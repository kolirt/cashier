<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Infrastructure\Persistence\Eloquent\Core\Model;

/**
 * A single global key/value system setting. Values flagged `is_encrypted` are
 * stored ciphered (see App\Infrastructure\Services\SystemSettings). This table
 * is intentionally simple and has no domain entity of its own.
 */
class SystemSettingModel extends Model
{
    protected $table = 'system_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = true;

    protected $fillable = [
        'key',
        'value',
        'is_encrypted',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): object
    {
        return $this;
    }
}
