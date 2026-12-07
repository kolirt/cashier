<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Interfaces\Repositories\AggregatorIncomingOrder\AggregatorIncomingOrderRepositoryInterface;
use App\Application\Interfaces\Repositories\AggregatorProductMapping\AggregatorProductMappingRepositoryInterface;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeIsActiveCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeRegionCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeScopeCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeSearchCriteria;
use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeShopCriteria;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\CashRegister\Criteria\CashRegisterIsActiveCriteria;
use App\Application\Interfaces\Repositories\CashRegister\Criteria\CashRegisterSearchCriteria;
use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryIsActiveCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryRegionCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryScopeCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategorySearchCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryShopCriteria;
use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateIsActiveCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateRegionCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateScopeCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateSearchCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateShopCriteria;
use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Application\Interfaces\Repositories\City\Criteria\CityIsActiveCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CityRegionCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CityScopeCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CitySearchCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CityShopCriteria;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientIsActiveCriteria;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientScopeCriteria;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientSearchCriteria;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientShopCriteria;
use App\Application\Interfaces\Repositories\ClientAddress\ClientAddressRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientMessage\ClientMessageRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientReceiver\ClientReceiverRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientTransaction\ClientTransactionRepositoryInterface;
use App\Application\Interfaces\Repositories\CrmUser\Criteria\CrmUserSearchCriteria;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodIsActiveCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodRegionCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodScopeCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodSearchCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodShopCriteria;
use App\Application\Interfaces\Repositories\DeliveryMethod\DeliveryMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountIsActiveCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountRegionCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountScopeCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountShopCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountVariationCriteria;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Repositories\DomainEventLog\DomainEventLogRepositoryInterface;
use App\Application\Interfaces\Repositories\Example\ExampleRepositoryInterface;
use App\Application\Interfaces\Repositories\FiscalCondition\Criteria\FiscalConditionShopCriteria;
use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientIsActiveCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientRegionCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientScopeCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientSearchCriteria;
use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientShopCriteria;
use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenIsActiveCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenRegionCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenScopeCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenSearchCriteria;
use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenShopCriteria;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionRegionCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionScopeCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionSearchCriteria;
use App\Application\Interfaces\Repositories\Option\Criteria\OptionShopCriteria;
use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderClientCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderPaymentStatusCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderScopeCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderSearchCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderShopCriteria;
use App\Application\Interfaces\Repositories\Order\Criteria\OrderStatusCriteria;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Repositories\Page\Criteria\PageScopeCriteria;
use App\Application\Interfaces\Repositories\Page\Criteria\PageSearchCriteria;
use App\Application\Interfaces\Repositories\Page\Criteria\PageShopCriteria;
use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Repositories\PageAddition\PageAdditionRepositoryInterface;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodIsActiveCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodRegionCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodScopeCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodSearchCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodShopCriteria;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductCategoryCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductIsActiveCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductRegionCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductScopeCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductSearchCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductShopCriteria;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationIsActiveCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationProductCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationRegionCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationScopeCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationShopCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeIsActiveCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeRegionCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeScopeCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeSearchCriteria;
use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeShopCriteria;
use App\Application\Interfaces\Repositories\Promocode\PromocodeRepositoryInterface;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionRegionCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionScopeCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionSearchCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionShopCriteria;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionScopeCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionSearchCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\Criteria\ShopIdsCriteria;
use App\Application\Interfaces\Repositories\Shop\Criteria\ShopIsActiveCriteria;
use App\Application\Interfaces\Repositories\Shop\Criteria\ShopSearchCriteria;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Repositories\ShopAggregatorSetting\ShopAggregatorSettingRepositoryInterface;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetCityCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetIsActiveCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetScopeCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetSearchCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetShopCriteria;
use App\Application\Interfaces\Repositories\Street\StreetRepositoryInterface;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagIsActiveCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagRegionCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagScopeCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagSearchCriteria;
use App\Application\Interfaces\Repositories\Tag\Criteria\TagShopCriteria;
use App\Application\Interfaces\Repositories\Tag\TagRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneIsActiveCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneKitchenCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneScopeCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneSearchCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneShopCriteria;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\AuthServiceInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\FrontpadClientInterface;
use App\Application\Interfaces\Services\PasswordHasherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\Privat24ClientInterface;
use App\Application\Interfaces\Services\SmsSenderInterface;
use App\Application\Interfaces\Services\SystemSettingsInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Interfaces\Services\WayforpayGatewayInterface;
use App\Application\Services\Aggregators\AggregatorRegistry;
use App\Application\Services\Aggregators\GlovoAdapter;
use App\Infrastructure\Persistence\Eloquent\Core\CriteriaResolver;
use App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType\EloquentBalanceTypeIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType\EloquentBalanceTypeRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType\EloquentBalanceTypeScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType\EloquentBalanceTypeSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType\EloquentBalanceTypeShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\CashRegister\EloquentCashRegisterIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\CashRegister\EloquentCashRegisterSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Category\EloquentCategoryIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Category\EloquentCategoryRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Category\EloquentCategoryScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Category\EloquentCategorySearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Category\EloquentCategoryShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Certificate\EloquentCertificateIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Certificate\EloquentCertificateRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Certificate\EloquentCertificateScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Certificate\EloquentCertificateSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Certificate\EloquentCertificateShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\City\EloquentCityIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\City\EloquentCityRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\City\EloquentCityScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\City\EloquentCitySearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\City\EloquentCityShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Client\EloquentClientIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Client\EloquentClientScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Client\EloquentClientSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Client\EloquentClientShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\CrmUser\EloquentCrmUserSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod\EloquentDeliveryMethodIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod\EloquentDeliveryMethodRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod\EloquentDeliveryMethodScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod\EloquentDeliveryMethodSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod\EloquentDeliveryMethodShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Discount\EloquentDiscountIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Discount\EloquentDiscountRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Discount\EloquentDiscountScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Discount\EloquentDiscountShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Discount\EloquentDiscountVariationCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\FiscalCondition\EloquentFiscalConditionShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Ingredient\EloquentIngredientIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Ingredient\EloquentIngredientRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Ingredient\EloquentIngredientScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Ingredient\EloquentIngredientSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Ingredient\EloquentIngredientShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Kitchen\EloquentKitchenIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Kitchen\EloquentKitchenRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Kitchen\EloquentKitchenScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Kitchen\EloquentKitchenSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Kitchen\EloquentKitchenShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Option\EloquentOptionIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Option\EloquentOptionRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Option\EloquentOptionScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Option\EloquentOptionSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Option\EloquentOptionShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Order\EloquentOrderClientCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Order\EloquentOrderPaymentStatusCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Order\EloquentOrderScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Order\EloquentOrderSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Order\EloquentOrderShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Order\EloquentOrderStatusCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Page\EloquentPageScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Page\EloquentPageSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Page\EloquentPageShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod\EloquentPaymentMethodIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod\EloquentPaymentMethodRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod\EloquentPaymentMethodScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod\EloquentPaymentMethodSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod\EloquentPaymentMethodShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Product\EloquentProductCategoryCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Product\EloquentProductIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Product\EloquentProductRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Product\EloquentProductScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Product\EloquentProductSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Product\EloquentProductShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation\EloquentProductVariationIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation\EloquentProductVariationProductCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation\EloquentProductVariationRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation\EloquentProductVariationScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation\EloquentProductVariationShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promocode\EloquentPromocodeIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promocode\EloquentPromocodeRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promocode\EloquentPromocodeScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promocode\EloquentPromocodeSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promocode\EloquentPromocodeShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promotion\EloquentPromotionIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promotion\EloquentPromotionRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promotion\EloquentPromotionScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promotion\EloquentPromotionSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Promotion\EloquentPromotionShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Region\EloquentRegionIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Region\EloquentRegionScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Region\EloquentRegionSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Region\EloquentRegionShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Shop\EloquentShopIdsCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Shop\EloquentShopIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Shop\EloquentShopSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Street\EloquentStreetCityCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Street\EloquentStreetIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Street\EloquentStreetScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Street\EloquentStreetSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Street\EloquentStreetShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Tag\EloquentTagIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Tag\EloquentTagRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Tag\EloquentTagScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Tag\EloquentTagSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Tag\EloquentTagShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Zone\EloquentZoneIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Zone\EloquentZoneKitchenCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Zone\EloquentZoneScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Zone\EloquentZoneSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Criteria\Zone\EloquentZoneShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentAggregatorIncomingOrderRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentAggregatorProductMappingRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentBalanceTypeRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCashRegisterRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCategoryRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCertificateRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCityRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentClientAddressRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentClientBalanceRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentClientMessageRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentClientReceiverRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentClientRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentClientTransactionRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCrmUserGrantRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCrmUserRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentDeliveryMethodRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentDiscountRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentDomainEventLogRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentExampleRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentFiscalConditionRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentIngredientRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentKitchenRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentOptionRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentOrderReceiptRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentOrderRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentPageAdditionRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentPageRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentPaymentMethodRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentProductRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentProductVariationRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentPromocodeRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentPromotionRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentRegionRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentShopAggregatorSettingRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentShopRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentStreetRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentTagRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentZoneRepository;
use App\Infrastructure\Services\AuthService;
use App\Infrastructure\Services\Checkbox\FakeCheckboxClient;
use App\Infrastructure\Services\Checkbox\HttpCheckboxClient;
use App\Infrastructure\Services\EventDispatcher;
use App\Infrastructure\Services\Frontpad\FakeFrontpadClient;
use App\Infrastructure\Services\Frontpad\HttpFrontpadClient;
use App\Infrastructure\Services\LogSmsSender;
use App\Infrastructure\Services\PasswordHasher;
use App\Infrastructure\Services\PermissionChecker;
use App\Infrastructure\Services\Privat24\FakePrivat24Client;
use App\Infrastructure\Services\Privat24\HttpPrivat24Client;
use App\Infrastructure\Services\SystemSettings;
use App\Infrastructure\Services\Transaction;
use App\Infrastructure\Services\Wayforpay\WayforpayGateway;
use Illuminate\Support\ServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    /**
     * Dependency injection wiring hub for the Domain/Application layers.
     * Bind interfaces from `03-Application/Interfaces/` to their
     * Infrastructure implementations here, grouped by kind.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        /** Services */
        AuthServiceInterface::class => AuthService::class,
        EventDispatcherInterface::class => EventDispatcher::class,
        PasswordHasherInterface::class => PasswordHasher::class,
        PermissionCheckerInterface::class => PermissionChecker::class,
        SmsSenderInterface::class => LogSmsSender::class,
        SystemSettingsInterface::class => SystemSettings::class,
        TransactionInterface::class => Transaction::class,
        WayforpayGatewayInterface::class => WayforpayGateway::class,

        /** Repositories */
        CrmUserRepositoryInterface::class => EloquentCrmUserRepository::class,
        CrmUserGrantRepositoryInterface::class => EloquentCrmUserGrantRepository::class,
        DomainEventLogRepositoryInterface::class => EloquentDomainEventLogRepository::class,
        ExampleRepositoryInterface::class => EloquentExampleRepository::class,
        ShopRepositoryInterface::class => EloquentShopRepository::class,
        RegionRepositoryInterface::class => EloquentRegionRepository::class,
        CityRepositoryInterface::class => EloquentCityRepository::class,
        StreetRepositoryInterface::class => EloquentStreetRepository::class,
        ZoneRepositoryInterface::class => EloquentZoneRepository::class,
        KitchenRepositoryInterface::class => EloquentKitchenRepository::class,
        DeliveryMethodRepositoryInterface::class => EloquentDeliveryMethodRepository::class,
        PaymentMethodRepositoryInterface::class => EloquentPaymentMethodRepository::class,
        CategoryRepositoryInterface::class => EloquentCategoryRepository::class,
        TagRepositoryInterface::class => EloquentTagRepository::class,
        OptionRepositoryInterface::class => EloquentOptionRepository::class,
        IngredientRepositoryInterface::class => EloquentIngredientRepository::class,
        ProductRepositoryInterface::class => EloquentProductRepository::class,
        ProductVariationRepositoryInterface::class => EloquentProductVariationRepository::class,
        PromotionRepositoryInterface::class => EloquentPromotionRepository::class,
        DiscountRepositoryInterface::class => EloquentDiscountRepository::class,
        PromocodeRepositoryInterface::class => EloquentPromocodeRepository::class,
        CertificateRepositoryInterface::class => EloquentCertificateRepository::class,
        OrderRepositoryInterface::class => EloquentOrderRepository::class,
        PageRepositoryInterface::class => EloquentPageRepository::class,
        PageAdditionRepositoryInterface::class => EloquentPageAdditionRepository::class,
        ClientRepositoryInterface::class => EloquentClientRepository::class,
        ClientAddressRepositoryInterface::class => EloquentClientAddressRepository::class,
        ClientReceiverRepositoryInterface::class => EloquentClientReceiverRepository::class,
        ClientMessageRepositoryInterface::class => EloquentClientMessageRepository::class,
        BalanceTypeRepositoryInterface::class => EloquentBalanceTypeRepository::class,
        ClientBalanceRepositoryInterface::class => EloquentClientBalanceRepository::class,
        ClientTransactionRepositoryInterface::class => EloquentClientTransactionRepository::class,
        CashRegisterRepositoryInterface::class => EloquentCashRegisterRepository::class,
        FiscalConditionRepositoryInterface::class => EloquentFiscalConditionRepository::class,
        OrderReceiptRepositoryInterface::class => EloquentOrderReceiptRepository::class,
        AggregatorProductMappingRepositoryInterface::class => EloquentAggregatorProductMappingRepository::class,
        AggregatorIncomingOrderRepositoryInterface::class => EloquentAggregatorIncomingOrderRepository::class,
        ShopAggregatorSettingRepositoryInterface::class => EloquentShopAggregatorSettingRepository::class,
    ];

    public function register(): void
    {
        // Aggregator adapters: one registry, adapters registered by key. Adding
        // Bolt is a matter of resolving+registering another adapter here.
        $this->app->singleton(AggregatorRegistry::class, function ($app) {
            $registry = new AggregatorRegistry;
            $registry->register($app->make(GlovoAdapter::class));

            return $registry;
        });

        // Frontpad client: the real HTTP client in every environment except
        // testing, where a deterministic in-memory fake is shared (singleton)
        // between the test and the queued job that resolves it.
        $this->app->singleton(FakeFrontpadClient::class);

        $this->app->bind(FrontpadClientInterface::class, function ($app) {
            return $app->environment('testing')
                ? $app->make(FakeFrontpadClient::class)
                : $app->make(HttpFrontpadClient::class);
        });

        // Checkbox client: deterministic in-memory fake in tests (shared as a
        // singleton so the command, the queued job and the test drive the same
        // shift state), the real HTTP client everywhere else.
        $this->app->singleton(FakeCheckboxClient::class);

        $this->app->bind(CheckboxClientInterface::class, function ($app) {
            return $app->environment('testing')
                ? $app->make(FakeCheckboxClient::class)
                : $app->make(HttpCheckboxClient::class);
        });

        // Privat24 read-only client.
        $this->app->singleton(FakePrivat24Client::class);

        $this->app->bind(Privat24ClientInterface::class, function ($app) {
            return $app->environment('testing')
                ? $app->make(FakePrivat24Client::class)
                : $app->make(HttpPrivat24Client::class);
        });
    }

    public function boot(): void
    {
        CriteriaResolver::register(
            CrmUserSearchCriteria::class,
            EloquentCrmUserSearchCriteria::class,
        );

        CriteriaResolver::register(
            ShopSearchCriteria::class,
            EloquentShopSearchCriteria::class,
        );
        CriteriaResolver::register(
            ShopIsActiveCriteria::class,
            EloquentShopIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            ShopIdsCriteria::class,
            EloquentShopIdsCriteria::class,
        );

        CriteriaResolver::register(
            RegionSearchCriteria::class,
            EloquentRegionSearchCriteria::class,
        );
        CriteriaResolver::register(
            RegionShopCriteria::class,
            EloquentRegionShopCriteria::class,
        );
        CriteriaResolver::register(
            RegionIsActiveCriteria::class,
            EloquentRegionIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            RegionScopeCriteria::class,
            EloquentRegionScopeCriteria::class,
        );

        CriteriaResolver::register(
            CityShopCriteria::class,
            EloquentCityShopCriteria::class,
        );
        CriteriaResolver::register(
            StreetShopCriteria::class,
            EloquentStreetShopCriteria::class,
        );
        CriteriaResolver::register(
            KitchenShopCriteria::class,
            EloquentKitchenShopCriteria::class,
        );
        CriteriaResolver::register(
            ZoneShopCriteria::class,
            EloquentZoneShopCriteria::class,
        );
        CriteriaResolver::register(
            DeliveryMethodShopCriteria::class,
            EloquentDeliveryMethodShopCriteria::class,
        );
        CriteriaResolver::register(
            PaymentMethodShopCriteria::class,
            EloquentPaymentMethodShopCriteria::class,
        );

        CriteriaResolver::register(
            CategorySearchCriteria::class,
            EloquentCategorySearchCriteria::class,
        );
        CriteriaResolver::register(
            CategoryRegionCriteria::class,
            EloquentCategoryRegionCriteria::class,
        );
        CriteriaResolver::register(
            CategoryIsActiveCriteria::class,
            EloquentCategoryIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            CategoryScopeCriteria::class,
            EloquentCategoryScopeCriteria::class,
        );
        CriteriaResolver::register(
            CategoryShopCriteria::class,
            EloquentCategoryShopCriteria::class,
        );

        CriteriaResolver::register(
            TagSearchCriteria::class,
            EloquentTagSearchCriteria::class,
        );
        CriteriaResolver::register(
            TagRegionCriteria::class,
            EloquentTagRegionCriteria::class,
        );
        CriteriaResolver::register(
            TagIsActiveCriteria::class,
            EloquentTagIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            TagScopeCriteria::class,
            EloquentTagScopeCriteria::class,
        );
        CriteriaResolver::register(
            TagShopCriteria::class,
            EloquentTagShopCriteria::class,
        );

        CriteriaResolver::register(
            OptionSearchCriteria::class,
            EloquentOptionSearchCriteria::class,
        );
        CriteriaResolver::register(
            OptionRegionCriteria::class,
            EloquentOptionRegionCriteria::class,
        );
        CriteriaResolver::register(
            OptionIsActiveCriteria::class,
            EloquentOptionIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            OptionScopeCriteria::class,
            EloquentOptionScopeCriteria::class,
        );
        CriteriaResolver::register(
            OptionShopCriteria::class,
            EloquentOptionShopCriteria::class,
        );

        CriteriaResolver::register(
            IngredientSearchCriteria::class,
            EloquentIngredientSearchCriteria::class,
        );
        CriteriaResolver::register(
            IngredientRegionCriteria::class,
            EloquentIngredientRegionCriteria::class,
        );
        CriteriaResolver::register(
            IngredientIsActiveCriteria::class,
            EloquentIngredientIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            IngredientScopeCriteria::class,
            EloquentIngredientScopeCriteria::class,
        );
        CriteriaResolver::register(
            IngredientShopCriteria::class,
            EloquentIngredientShopCriteria::class,
        );

        CriteriaResolver::register(
            ProductSearchCriteria::class,
            EloquentProductSearchCriteria::class,
        );
        CriteriaResolver::register(
            ProductRegionCriteria::class,
            EloquentProductRegionCriteria::class,
        );
        CriteriaResolver::register(
            ProductIsActiveCriteria::class,
            EloquentProductIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            ProductScopeCriteria::class,
            EloquentProductScopeCriteria::class,
        );
        CriteriaResolver::register(
            ProductShopCriteria::class,
            EloquentProductShopCriteria::class,
        );
        CriteriaResolver::register(
            ProductCategoryCriteria::class,
            EloquentProductCategoryCriteria::class,
        );

        CriteriaResolver::register(
            ProductVariationProductCriteria::class,
            EloquentProductVariationProductCriteria::class,
        );
        CriteriaResolver::register(
            ProductVariationRegionCriteria::class,
            EloquentProductVariationRegionCriteria::class,
        );
        CriteriaResolver::register(
            ProductVariationShopCriteria::class,
            EloquentProductVariationShopCriteria::class,
        );
        CriteriaResolver::register(
            ProductVariationIsActiveCriteria::class,
            EloquentProductVariationIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            ProductVariationScopeCriteria::class,
            EloquentProductVariationScopeCriteria::class,
        );

        CriteriaResolver::register(
            CitySearchCriteria::class,
            EloquentCitySearchCriteria::class,
        );
        CriteriaResolver::register(
            CityRegionCriteria::class,
            EloquentCityRegionCriteria::class,
        );
        CriteriaResolver::register(
            CityIsActiveCriteria::class,
            EloquentCityIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            CityScopeCriteria::class,
            EloquentCityScopeCriteria::class,
        );

        CriteriaResolver::register(
            StreetSearchCriteria::class,
            EloquentStreetSearchCriteria::class,
        );
        CriteriaResolver::register(
            StreetCityCriteria::class,
            EloquentStreetCityCriteria::class,
        );
        CriteriaResolver::register(
            StreetIsActiveCriteria::class,
            EloquentStreetIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            StreetScopeCriteria::class,
            EloquentStreetScopeCriteria::class,
        );

        CriteriaResolver::register(
            ZoneSearchCriteria::class,
            EloquentZoneSearchCriteria::class,
        );
        CriteriaResolver::register(
            ZoneKitchenCriteria::class,
            EloquentZoneKitchenCriteria::class,
        );
        CriteriaResolver::register(
            ZoneIsActiveCriteria::class,
            EloquentZoneIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            ZoneScopeCriteria::class,
            EloquentZoneScopeCriteria::class,
        );

        CriteriaResolver::register(
            KitchenSearchCriteria::class,
            EloquentKitchenSearchCriteria::class,
        );
        CriteriaResolver::register(
            KitchenRegionCriteria::class,
            EloquentKitchenRegionCriteria::class,
        );
        CriteriaResolver::register(
            KitchenIsActiveCriteria::class,
            EloquentKitchenIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            KitchenScopeCriteria::class,
            EloquentKitchenScopeCriteria::class,
        );

        CriteriaResolver::register(
            DeliveryMethodSearchCriteria::class,
            EloquentDeliveryMethodSearchCriteria::class,
        );
        CriteriaResolver::register(
            DeliveryMethodRegionCriteria::class,
            EloquentDeliveryMethodRegionCriteria::class,
        );
        CriteriaResolver::register(
            DeliveryMethodIsActiveCriteria::class,
            EloquentDeliveryMethodIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            DeliveryMethodScopeCriteria::class,
            EloquentDeliveryMethodScopeCriteria::class,
        );

        CriteriaResolver::register(
            PaymentMethodSearchCriteria::class,
            EloquentPaymentMethodSearchCriteria::class,
        );
        CriteriaResolver::register(
            PaymentMethodRegionCriteria::class,
            EloquentPaymentMethodRegionCriteria::class,
        );
        CriteriaResolver::register(
            PaymentMethodIsActiveCriteria::class,
            EloquentPaymentMethodIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            PaymentMethodScopeCriteria::class,
            EloquentPaymentMethodScopeCriteria::class,
        );

        CriteriaResolver::register(
            PromotionSearchCriteria::class,
            EloquentPromotionSearchCriteria::class,
        );
        CriteriaResolver::register(
            PromotionRegionCriteria::class,
            EloquentPromotionRegionCriteria::class,
        );
        CriteriaResolver::register(
            PromotionIsActiveCriteria::class,
            EloquentPromotionIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            PromotionScopeCriteria::class,
            EloquentPromotionScopeCriteria::class,
        );
        CriteriaResolver::register(
            PromotionShopCriteria::class,
            EloquentPromotionShopCriteria::class,
        );

        CriteriaResolver::register(
            DiscountRegionCriteria::class,
            EloquentDiscountRegionCriteria::class,
        );
        CriteriaResolver::register(
            DiscountIsActiveCriteria::class,
            EloquentDiscountIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            DiscountScopeCriteria::class,
            EloquentDiscountScopeCriteria::class,
        );
        CriteriaResolver::register(
            DiscountShopCriteria::class,
            EloquentDiscountShopCriteria::class,
        );
        CriteriaResolver::register(
            DiscountVariationCriteria::class,
            EloquentDiscountVariationCriteria::class,
        );

        CriteriaResolver::register(
            PromocodeSearchCriteria::class,
            EloquentPromocodeSearchCriteria::class,
        );
        CriteriaResolver::register(
            PromocodeRegionCriteria::class,
            EloquentPromocodeRegionCriteria::class,
        );
        CriteriaResolver::register(
            PromocodeIsActiveCriteria::class,
            EloquentPromocodeIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            PromocodeScopeCriteria::class,
            EloquentPromocodeScopeCriteria::class,
        );
        CriteriaResolver::register(
            PromocodeShopCriteria::class,
            EloquentPromocodeShopCriteria::class,
        );

        CriteriaResolver::register(
            CertificateSearchCriteria::class,
            EloquentCertificateSearchCriteria::class,
        );
        CriteriaResolver::register(
            CertificateRegionCriteria::class,
            EloquentCertificateRegionCriteria::class,
        );
        CriteriaResolver::register(
            CertificateIsActiveCriteria::class,
            EloquentCertificateIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            CertificateScopeCriteria::class,
            EloquentCertificateScopeCriteria::class,
        );
        CriteriaResolver::register(
            CertificateShopCriteria::class,
            EloquentCertificateShopCriteria::class,
        );

        CriteriaResolver::register(
            OrderShopCriteria::class,
            EloquentOrderShopCriteria::class,
        );
        CriteriaResolver::register(
            OrderClientCriteria::class,
            EloquentOrderClientCriteria::class,
        );
        CriteriaResolver::register(
            OrderStatusCriteria::class,
            EloquentOrderStatusCriteria::class,
        );
        CriteriaResolver::register(
            OrderPaymentStatusCriteria::class,
            EloquentOrderPaymentStatusCriteria::class,
        );
        CriteriaResolver::register(
            OrderSearchCriteria::class,
            EloquentOrderSearchCriteria::class,
        );
        CriteriaResolver::register(
            OrderScopeCriteria::class,
            EloquentOrderScopeCriteria::class,
        );

        CriteriaResolver::register(
            PageScopeCriteria::class,
            EloquentPageScopeCriteria::class,
        );
        CriteriaResolver::register(
            PageShopCriteria::class,
            EloquentPageShopCriteria::class,
        );
        CriteriaResolver::register(
            PageSearchCriteria::class,
            EloquentPageSearchCriteria::class,
        );

        CriteriaResolver::register(
            ClientScopeCriteria::class,
            EloquentClientScopeCriteria::class,
        );
        CriteriaResolver::register(
            ClientShopCriteria::class,
            EloquentClientShopCriteria::class,
        );
        CriteriaResolver::register(
            ClientSearchCriteria::class,
            EloquentClientSearchCriteria::class,
        );
        CriteriaResolver::register(
            ClientIsActiveCriteria::class,
            EloquentClientIsActiveCriteria::class,
        );

        CriteriaResolver::register(
            BalanceTypeRegionCriteria::class,
            EloquentBalanceTypeRegionCriteria::class,
        );
        CriteriaResolver::register(
            BalanceTypeShopCriteria::class,
            EloquentBalanceTypeShopCriteria::class,
        );
        CriteriaResolver::register(
            BalanceTypeScopeCriteria::class,
            EloquentBalanceTypeScopeCriteria::class,
        );
        CriteriaResolver::register(
            BalanceTypeIsActiveCriteria::class,
            EloquentBalanceTypeIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            BalanceTypeSearchCriteria::class,
            EloquentBalanceTypeSearchCriteria::class,
        );

        CriteriaResolver::register(
            CashRegisterSearchCriteria::class,
            EloquentCashRegisterSearchCriteria::class,
        );
        CriteriaResolver::register(
            CashRegisterIsActiveCriteria::class,
            EloquentCashRegisterIsActiveCriteria::class,
        );
        CriteriaResolver::register(
            FiscalConditionShopCriteria::class,
            EloquentFiscalConditionShopCriteria::class,
        );
    }
}
