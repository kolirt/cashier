<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateShop;

use App\Application\Contexts\Crm\ShopManagement\Shared\ShopResponse;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\SmtpConfig;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DomainException;

final readonly class UpdateShopUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateShopInput $input): ShopResponse
    {
        $shopId = ShopId::fromString($input->id);

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Shops,
            PermissionAction::Update,
            scopeShopId: $shopId,
        );

        $domain = ShopDomain::fromOptionalString($input->domain);

        if (!is_null($domain) && $this->shops->existsByDomain($domain, $shopId)) {
            throw new DomainException('Домен вже використовується іншим магазином.');
        }

        $shop = $this->transaction->execute(function () use ($input, $shopId, $domain) {
            $shop = $this->shops->lockForUpdate()->find($shopId);

            if (is_null($shop)) {
                throw EntityNotFoundException::create('Shop', $input->id);
            }

            $context = new ShopCrmContext($shop);
            $context
                ->rename(ShopName::fromString($input->name))
                ->changeType(ShopType::from($input->type))
                ->changeDomain($domain)
                ->changeLanguages(ShopLanguages::fromArray($input->languages))
                ->changeAuthMethods(ShopAuthMethods::fromArray($input->authMethods));

            if ($input->hasSmtpConfig) {
                $context->changeSmtpConfig(
                    is_null($input->smtpConfig) ? null : SmtpConfig::fromArray($input->smtpConfig),
                );
            }

            $context->recordUpdated();

            $this->shops->save($shop);

            return $shop;
        });

        $this->eventDispatcher->dispatchAll([$shop]);

        return ShopResponse::fromEntity($shop);
    }
}
