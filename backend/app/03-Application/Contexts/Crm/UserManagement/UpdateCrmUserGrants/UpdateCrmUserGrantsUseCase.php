<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\UpdateCrmUserGrants;

use App\Application\Contexts\Crm\UserManagement\Shared\CrmUserGrantsResponse;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\Ulid;

final readonly class UpdateCrmUserGrantsUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private CrmUserGrantRepositoryInterface $grants,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateCrmUserGrantsInput $input): CrmUserGrantsResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::Update,
        );

        $userId = CrmUserId::fromString($input->userId);

        if (is_null($this->users->find($userId))) {
            throw EntityNotFoundException::create('CrmUser', $input->userId);
        }

        $grants = $this->buildGrants($userId, $input->grants);

        $this->transaction->execute(function () use ($userId, $grants) {
            $this->grants->replaceForUser($userId, $grants);
        });

        return CrmUserGrantsResponse::fromGrants($grants);
    }

    /**
     * @param  list<GrantSpecInput>  $specs
     * @return list<Grant>
     */
    private function buildGrants(CrmUserId $userId, array $specs): array
    {
        $grants = [];

        foreach ($specs as $spec) {
            $section = PermissionSection::from($spec->section);
            $action = PermissionAction::from($spec->action);
            $scope = $spec->scope;

            if ($scope === 'all') {
                $grants[] = Grant::create($userId, $section, $action, ScopeType::All, null);

                continue;
            }

            $scopeType = $scope === 'shops' ? ScopeType::Shop : ScopeType::Region;

            foreach ($spec->ids as $id) {
                $grants[] = Grant::create($userId, $section, $action, $scopeType, Ulid::fromString($id));
            }
        }

        return $grants;
    }
}
