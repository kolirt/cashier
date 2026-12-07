<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\UpdateMapping;

use App\Application\Contexts\Crm\Aggregators\Shared\AggregatorMappingResponse;
use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\ValueObjects\AggregatorProductMappingId;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class UpdateAggregatorMappingUseCase
{
    public function __construct(
        private AggregatorProductMappingRepositoryInterface $mappings,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateAggregatorMappingInput $input): AggregatorMappingResponse
    {
        $mapping = $this->mappings->find(AggregatorProductMappingId::fromString($input->id));

        if (is_null($mapping)) {
            throw EntityNotFoundException::create('AggregatorProductMapping', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Settings,
            PermissionAction::Update,
            scopeShopId: $mapping->getShopId(),
        );

        $mapping = $this->transaction->execute(function () use ($mapping, $input) {
            $mapping->retarget(
                ProductVariationId::fromOptionalString($input->productVariationId),
                FrontpadCode::fromOptionalString($input->frontpadCode),
            );

            $this->mappings->save($mapping);

            return $mapping;
        });

        return AggregatorMappingResponse::fromEntity($mapping);
    }
}
