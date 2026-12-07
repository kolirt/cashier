<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\DeleteMapping;

use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\ValueObjects\AggregatorProductMappingId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteAggregatorMappingUseCase
{
    public function __construct(
        private AggregatorProductMappingRepositoryInterface $mappings,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteAggregatorMappingInput $input): void
    {
        $id = AggregatorProductMappingId::fromString($input->id);
        $mapping = $this->mappings->find($id);

        if (is_null($mapping)) {
            throw EntityNotFoundException::create('AggregatorProductMapping', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Settings,
            PermissionAction::Delete,
            scopeShopId: $mapping->getShopId(),
        );

        $this->transaction->execute(function () use ($id): void {
            $this->mappings->delete($id);
        });
    }
}
