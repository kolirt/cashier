<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\CreateCertificate;

use App\Application\Contexts\Crm\Promo\Shared\CertificateResponse;
use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Contexts\CertificateCrmContext;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

final readonly class CreateCertificateUseCase
{
    public function __construct(
        private CertificateRepositoryInterface $certificates,
        private RegionRepositoryInterface $regions,
        private ClientRepositoryInterface $clients,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateCertificateInput $input): CertificateResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A certificate is created under a region, so the grant is checked by
        // the region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Promo,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        if (!is_null($input->clientId)) {
            $client = $this->clients->find(ClientId::fromString($input->clientId));

            if (is_null($client) || $client->getShopId()->notEquals($region->getShopId())) {
                throw ValidationException::withMessages([
                    'client_id' => __('promo.certificate_client_mismatch'),
                ]);
            }
        }

        $code = CertificateCode::fromString(
            is_null($input->code) ? strtoupper(bin2hex(random_bytes(8))) : $input->code,
        );

        if ($this->certificates->existsByCode($regionId, $code)) {
            throw ValidationException::withMessages([
                'code' => __('promo.certificate_code_taken'),
            ]);
        }

        $certificate = $this->transaction->execute(function () use ($input, $regionId, $code) {
            $certificate = CertificateCrmContext::create(
                regionId: $regionId,
                clientId: ClientId::fromOptionalString($input->clientId),
                code: $code,
                nominal: Cents::fromInt($input->nominal),
                expiresAt: is_null($input->expiresAt) ? null : new DateTimeImmutable($input->expiresAt),
            )->getCertificate();

            $this->certificates->save($certificate);

            return $certificate;
        });

        $this->eventDispatcher->dispatchAll([$certificate]);

        return CertificateResponse::fromEntity($certificate);
    }
}
