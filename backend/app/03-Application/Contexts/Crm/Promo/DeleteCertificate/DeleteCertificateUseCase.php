<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\DeleteCertificate;

use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Promo\Entities\Certificate\Contexts\CertificateCrmContext;
use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteCertificateUseCase
{
    public function __construct(
        private CertificateRepositoryInterface $certificates,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteCertificateInput $input): void
    {
        $certificateId = CertificateId::fromString($input->id);

        $certificate = $this->certificates->find($certificateId);

        if (is_null($certificate)) {
            throw EntityNotFoundException::create('Certificate', $input->id);
        }

        $region = $this->regions->find($certificate->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $certificate->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $certificate = $this->transaction->execute(function () use ($input, $certificateId) {
            $certificate = $this->certificates->lockForUpdate()->find($certificateId);

            if (is_null($certificate)) {
                throw EntityNotFoundException::create('Certificate', $input->id);
            }

            $this->certificates->delete($certificateId);

            return $certificate;
        });

        (new CertificateCrmContext($certificate))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$certificate]);
    }
}
