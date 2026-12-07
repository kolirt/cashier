<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\ListClients;

use App\Application\Contexts\Crm\Clients\ListClients\Response\ClientListResponse;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientIsActiveCriteria;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientScopeCriteria;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientSearchCriteria;
use App\Application\Interfaces\Repositories\Client\Criteria\ClientShopCriteria;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListClientsUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListClientsQuery $query): ClientListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Clients,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops);

        if (!$unrestricted && $allowedShops === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Clients->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->clients
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new ClientScopeCriteria($allowedShops ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new ClientShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new ClientSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new ClientIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return ClientListResponse::fromResult($result);
    }
}
