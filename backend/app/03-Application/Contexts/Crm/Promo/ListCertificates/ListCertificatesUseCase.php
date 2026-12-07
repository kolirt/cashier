<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ListCertificates;

use App\Application\Contexts\Crm\Promo\ListCertificates\Response\CertificateListResponse;
use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateIsActiveCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateRegionCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateScopeCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateSearchCriteria;
use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateShopCriteria;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListCertificatesUseCase
{
    public function __construct(
        private CertificateRepositoryInterface $certificates,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListCertificatesQuery $query): CertificateListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A certificate is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Promo,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Promo,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Promo->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->certificates
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new CertificateScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new CertificateRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new CertificateShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new CertificateSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new CertificateIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return CertificateListResponse::fromResult($result);
    }
}
