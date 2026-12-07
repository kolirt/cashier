<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Storefront\GetConfig;

use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodIsActiveCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodRegionCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Exceptions\EntityNotFoundException;

/**
 * The public storefront configuration for a shop (resolved by Host): identity,
 * languages, enabled login methods, and the active regions with their public
 * payment methods. WayForPay secrets never leave the backend.
 */
final readonly class GetConfigUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private RegionRepositoryInterface $regions,
        private PaymentMethodRepositoryInterface $paymentMethods,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(string $shopId): array
    {
        $shop = $this->shops->find(ShopId::fromString($shopId));

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $shopId);
        }

        $languages = $shop->getLanguages();

        $regions = $this->regions
            ->withCriteria(new RegionShopCriteria($shopId))
            ->withCriteria(new RegionIsActiveCriteria(true))
            ->get();

        return [
            'name' => $shop->getName()->getValue(),
            'type' => $shop->getType()->getValue(),
            'languages' => $languages->toArray(),
            'default_language' => $languages->default(),
            'auth_methods' => $shop->getAuthMethods()->toArray(),
            'regions' => array_map(
                fn (Region $region) => [
                    'id' => $region->getId()->getValueAsString(),
                    'name' => $region->getName()->toArray(),
                    'payment_methods' => array_map(
                        fn (PaymentMethod $method) => [
                            'id' => $method->getId()->getValueAsString(),
                            'code' => $method->getType()->getValue(),
                            'name' => $method->getName()->toArray(),
                        ],
                        $this->paymentMethods
                            ->withCriteria(new PaymentMethodRegionCriteria($region->getId()->getValueAsString()))
                            ->withCriteria(new PaymentMethodIsActiveCriteria(true))
                            ->get(),
                    ),
                ],
                $regions,
            ),
        ];
    }
}
