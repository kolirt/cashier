<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Account\GetCertificates;

use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Certificate;

/**
 * The personal certificates issued to the authenticated client (read-only).
 */
final readonly class GetCertificatesUseCase
{
    public function __construct(
        private CertificateRepositoryInterface $certificates,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function execute(string $clientId): array
    {
        return array_map(
            static fn (Certificate $certificate) => [
                'id' => $certificate->getId()->getValueAsString(),
                'code' => $certificate->getCode()->getValue(),
                'nominal' => $certificate->getNominal()->getValue(),
                'balance' => $certificate->getBalance()->getValue(),
                'status' => $certificate->getStatus()->getValue(),
                'expires_at' => $certificate->getExpiresAt()?->format('c'),
            ],
            $this->certificates->forClient(ClientId::fromString($clientId)),
        );
    }
}
