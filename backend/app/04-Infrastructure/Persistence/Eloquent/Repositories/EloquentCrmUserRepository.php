<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\User;

final class EloquentCrmUserRepository extends EloquentRepository implements CrmUserRepositoryInterface
{
    public function find(CrmUserId $id): ?CrmUser
    {
        /** @var User|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findBySoftphoneLogin(string $login): ?CrmUser
    {
        /** @var User|null $model */
        $model = $this->query()->where('softphone_login', $login)->first();

        return $model?->toEntity();
    }

    public function save(CrmUser $user): void
    {
        if ($user->isCreated()) {
            User::query()->create([
                'id' => $user->getId()->getValueAsBinary(),
                'name' => $user->getName()->getValue(),
                'email' => $user->getEmail()->getValue(),
                'password' => $user->getPasswordHash()->getValue(),
                'is_admin' => $user->getIsAdmin()->getValue(),
                'is_active' => $user->getIsActive()->getValue(),
                'softphone_login' => $user->getSoftphoneLogin()?->getValue(),
            ]);
        } elseif ($user->isDirty()) {
            User::query()
                ->where('id', $user->getId()->getValueAsBinary())
                ->update($this->onlyDirty($user, [
                    'name' => ['name' => $user->getName()->getValue()],
                    'email' => ['email' => $user->getEmail()->getValue()],
                    'passwordHash' => ['password' => $user->getPasswordHash()->getValue()],
                    'isActive' => ['is_active' => $user->getIsActive()->getValue()],
                    'softphoneLogin' => ['softphone_login' => $user->getSoftphoneLogin()?->getValue()],
                ]));
        }

        $user->markAsPersisted();
    }

    public function delete(CrmUserId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return User::class;
    }
}
