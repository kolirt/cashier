<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\ListMappings;

use App\Application\Contexts\Crm\Aggregators\Shared\AggregatorMappingResponse;
use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ListAggregatorMappingsUseCase
{
    public function __construct(
        private AggregatorProductMappingRepositoryInterface $mappings,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function execute(ListAggregatorMappingsInput $input): array
    {
        $shopId = ShopId::fromString($input->shopId);
        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Settings,
            PermissionAction::View,
            scopeShopId: $shopId,
        );

        $aggregator = AggregatorType::from($input->aggregator);

        return array_map(
            fn ($mapping) => AggregatorMappingResponse::fromEntity($mapping)->toArray(),
            $this->mappings->listForShop($aggregator, $shopId),
        );
    }
}
