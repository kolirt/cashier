<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Infrastructure\Persistence\Eloquent\Models\CrmUserGrantModel;
use DateTimeImmutable;

final class EloquentCrmUserGrantRepository implements CrmUserGrantRepositoryInterface
{
    public function findForUser(CrmUserId $userId): array
    {
        return CrmUserGrantModel::query()
            ->where('user_id', $userId->getValueAsBinary())
            ->get()
            ->map(fn (CrmUserGrantModel $model) => $model->toEntity())
            ->all();
    }

    public function replaceForUser(CrmUserId $userId, array $grants): void
    {
        $this->deleteForUser($userId);

        $now = new DateTimeImmutable;

        foreach ($grants as $grant) {
            CrmUserGrantModel::query()->create([
                'id' => $grant->id->getValueAsBinary(),
                'user_id' => $grant->userId->getValueAsBinary(),
                'section' => $grant->section->getValue(),
                'action' => $grant->action->getValue(),
                'scope_type' => $grant->scopeType->getValue(),
                'scope_id' => $grant->scopeId?->getValueAsBinary(),
                'updated_at' => $now,
                'created_at' => $now,
            ]);
        }
    }

    public function deleteForUser(CrmUserId $userId): void
    {
        CrmUserGrantModel::query()
            ->where('user_id', $userId->getValueAsBinary())
            ->delete();
    }
}
