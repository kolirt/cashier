<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\UpdateCertificate;

use App\Application\Contexts\Crm\Promo\Shared\CertificateResponse;
use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Contexts\CertificateCrmContext;
use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

final readonly class UpdateCertificateUseCase
{
    public function __construct(
        private CertificateRepositoryInterface $certificates,
        private RegionRepositoryInterface $regions,
        private ClientRepositoryInterface $clients,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateCertificateInput $input): CertificateResponse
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
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        if ($input->hasClientId && !is_null($input->clientId)) {
            $client = $this->clients->find(ClientId::fromString($input->clientId));

            if (is_null($client) || $client->getShopId()->notEquals($region->getShopId())) {
                throw ValidationException::withMessages([
                    'client_id' => __('promo.certificate_client_mismatch'),
                ]);
            }
        }

        $code = null;

        if ($input->hasCode) {
            $code = CertificateCode::fromString((string) $input->code);

            if ($this->certificates->existsByCode($certificate->getRegionId(), $code, $certificateId)) {
                throw ValidationException::withMessages([
                    'code' => __('promo.certificate_code_taken'),
                ]);
            }
        }

        $certificate = $this->transaction->execute(function () use ($input, $certificateId, $code) {
            $certificate = $this->certificates->lockForUpdate()->find($certificateId);

            if (is_null($certificate)) {
                throw EntityNotFoundException::create('Certificate', $input->id);
            }

            $context = new CertificateCrmContext($certificate);

            if (!is_null($code)) {
                $context->recode($code);
            }

            if ($input->hasClientId) {
                $context->assignClient(ClientId::fromOptionalString($input->clientId));
            }

            if ($input->hasExpiresAt) {
                $context->reexpire(is_null($input->expiresAt) ? null : new DateTimeImmutable($input->expiresAt));
            }

            $context->recordUpdated();

            $this->certificates->save($certificate);

            return $certificate;
        });

        $this->eventDispatcher->dispatchAll([$certificate]);

        return CertificateResponse::fromEntity($certificate);
    }
}
