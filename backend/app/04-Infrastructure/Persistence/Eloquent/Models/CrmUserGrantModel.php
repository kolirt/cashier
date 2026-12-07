<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Entities\Grant\ValueObjects\GrantId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\Ulid;

class CrmUserGrantModel extends ModelWithUlid
{
    protected $table = 'crm_user_grants';

    protected $fillable = [
        'id',
        'user_id',
        'section',
        'action',
        'scope_type',
        'scope_id',
        'updated_at',
        'created_at',
    ];

    protected $casts = [
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Grant
    {
        return new Grant(
            id: GrantId::fromBinary($this->id),
            userId: CrmUserId::fromBinary($this->user_id),
            section: PermissionSection::from($this->section),
            action: PermissionAction::from($this->action),
            scopeType: ScopeType::from($this->scope_type),
            scopeId: is_null($this->scope_id) ? null : Ulid::fromBinary($this->scope_id),
        );
    }
}
