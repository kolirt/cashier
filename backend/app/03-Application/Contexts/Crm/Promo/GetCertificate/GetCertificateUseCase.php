<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\GetCertificate;

use App\Application\Contexts\Crm\Promo\Shared\CertificateResponse;
use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetCertificateUseCase
{
    public function __construct(
        private CertificateRepositoryInterface $certificates,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetCertificateInput $input): CertificateResponse
    {
        $certificate = $this->certificates->find(CertificateId::fromString($input->id));

        if (is_null($certificate)) {
            throw EntityNotFoundException::create('Certificate', $input->id);
        }

        $region = $this->regions->find($certificate->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $certificate->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return CertificateResponse::fromEntity($certificate);
    }
}
