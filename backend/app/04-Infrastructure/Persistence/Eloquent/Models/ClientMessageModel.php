<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use LogicException;

class ClientMessageModel extends ModelWithUlid
{
    protected $table = 'client_messages';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'client_id',
        'region_id',
        'message',
        'is_otp',
        'otp_code',
        'otp_expires_at',
        'consumed_at',
        'sms_sent_at',
        'email_sent_at',
    ];

    protected $casts = [
        'is_otp' => 'boolean',
        'otp_expires_at' => 'immutable_datetime',
        'consumed_at' => 'immutable_datetime',
        'sms_sent_at' => 'immutable_datetime',
        'email_sent_at' => 'immutable_datetime',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): object
    {
        throw new LogicException('ClientMessageModel has no domain entity.');
    }
}
