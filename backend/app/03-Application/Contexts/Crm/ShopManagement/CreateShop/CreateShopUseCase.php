<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateShop;

use App\Application\Contexts\Crm\ShopManagement\Shared\ShopResponse;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\SmtpConfig;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use DomainException;

final readonly class CreateShopUseCase
{
    public function __construct(
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateShopInput $input): ShopResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Shops,
            PermissionAction::Create,
        );

        $domain = ShopDomain::fromOptionalString($input->domain);

        if (!is_null($domain) && $this->shops->existsByDomain($domain)) {
            throw new DomainException('Домен вже використовується іншим магазином.');
        }

        $shop = $this->transaction->execute(function () use ($input, $domain) {
            $shop = ShopCrmContext::create(
                name: ShopName::fromString($input->name),
                type: ShopType::from($input->type),
                domain: $domain,
                languages: ShopLanguages::fromArray($input->languages),
                authMethods: ShopAuthMethods::fromArray($input->authMethods),
                isActive: IsActive::fromBool($input->isActive),
                smtpConfig: is_null($input->smtpConfig) ? null : SmtpConfig::fromArray($input->smtpConfig),
            )->getShop();

            $this->shops->save($shop);

            return $shop;
        });

        $this->eventDispatcher->dispatchAll([$shop]);

        return ShopResponse::fromEntity($shop);
    }
}
