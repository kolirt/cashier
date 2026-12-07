<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\CreateMapping;

use App\Application\Contexts\Crm\Aggregators\Shared\AggregatorMappingResponse;
use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\AggregatorProductMapping;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

final readonly class CreateAggregatorMappingUseCase
{
    public function __construct(
        private AggregatorProductMappingRepositoryInterface $mappings,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateAggregatorMappingInput $input): AggregatorMappingResponse
    {
        $shopId = ShopId::fromString($input->shopId);
        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Settings,
            PermissionAction::Create,
            scopeShopId: $shopId,
        );

        $aggregator = AggregatorType::from($input->aggregator);
        $externalCode = ExternalCode::fromString($input->externalCode);

        if ($this->mappings->existsByExternalCode($aggregator, $shopId, $externalCode)) {
            throw ValidationException::withMessages([
                'external_code' => 'Мапінг для цього коду вже існує.',
            ]);
        }

        $mapping = $this->transaction->execute(function () use ($aggregator, $shopId, $externalCode, $input) {
            $mapping = AggregatorProductMapping::create(
                aggregator: $aggregator,
                shopId: $shopId,
                externalCode: $externalCode,
                productVariationId: ProductVariationId::fromOptionalString($input->productVariationId),
                frontpadCode: FrontpadCode::fromOptionalString($input->frontpadCode),
            );

            $this->mappings->save($mapping);

            return $mapping;
        });

        return AggregatorMappingResponse::fromEntity($mapping);
    }
}
