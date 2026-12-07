<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Certificate\Contexts;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\Entities\Certificate\Enums\CertificateStatus;
use App\Domain\Promo\Entities\Certificate\Events\CertificateWasCreated;
use App\Domain\Promo\Entities\Certificate\Events\CertificateWasDeleted;
use App\Domain\Promo\Entities\Certificate\Events\CertificateWasRedeemed;
use App\Domain\Promo\Entities\Certificate\Events\CertificateWasUpdated;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use DateTimeImmutable;
use DomainException;

final readonly class CertificateCrmContext
{
    public function __construct(
        private Certificate $certificate,
    ) {}

    public static function create(
        RegionId $regionId,
        ?ClientId $clientId,
        CertificateCode $code,
        Cents $nominal,
        ?DateTimeImmutable $expiresAt,
    ): self {
        $certificate = Certificate::create(
            regionId: $regionId,
            clientId: $clientId,
            code: $code,
            nominal: $nominal,
            expiresAt: $expiresAt,
        );

        $certificate->recordEvent(new CertificateWasCreated($certificate));

        return new self($certificate);
    }

    public function recode(CertificateCode $code): self
    {
        $this->certificate->changeCode($code);

        return $this;
    }

    public function reexpire(?DateTimeImmutable $expiresAt): self
    {
        $this->certificate->changeExpiresAt($expiresAt);

        return $this;
    }

    /**
     * Bind the certificate to a specific client (or make it bearer again).
     */
    public function assignClient(?ClientId $clientId): self
    {
        $this->certificate->changeClientId($clientId);

        return $this;
    }

    /**
     * Deduct an amount from the balance. Guards: the certificate must be
     * redeemable at the moment and the amount must fit the balance. A fully
     * spent certificate becomes Redeemed.
     *
     * NOTE: for a personal certificate (clientId set) the checkout flow
     * (stage 10) must additionally verify that the redeeming client IS the
     * bound client before calling redeem() — ownership is a checkout concern
     * because the client context does not exist here yet.
     */
    public function redeem(Cents $amount, DateTimeImmutable $moment): self
    {
        if ($amount->getValue() < 1) {
            throw new DomainException('Сума погашення сертифіката має бути більшою за нуль.');
        }

        if (!$this->certificate->isRedeemableAt($moment)) {
            throw new DomainException('Сертифікат недоступний для погашення.');
        }

        $balance = $this->certificate->getBalance()->getValue();

        if ($amount->getValue() > $balance) {
            throw new DomainException('Сума погашення перевищує баланс сертифіката.');
        }

        $remaining = Cents::fromInt($balance - $amount->getValue());

        $this->certificate->changeBalance($remaining);

        if ($remaining->getValue() === 0) {
            $this->certificate->changeStatus(CertificateStatus::Redeemed);
        }

        $this->certificate->recordEvent(new CertificateWasRedeemed($this->certificate, $amount));

        return $this;
    }

    /**
     * The CRM activation toggle: Active <-> Disabled. A redeemed certificate
     * cannot be re-activated.
     */
    public function toggleActive(): self
    {
        $status = $this->certificate->getStatus();

        if ($status === CertificateStatus::Redeemed) {
            throw new DomainException('Погашений сертифікат не можна активувати чи деактивувати.');
        }

        $this->certificate->changeStatus(
            $status === CertificateStatus::Active ? CertificateStatus::Disabled : CertificateStatus::Active,
        );

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->certificate->recordEvent(new CertificateWasUpdated($this->certificate));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->certificate->recordEvent(new CertificateWasDeleted($this->certificate->getId()));

        return $this;
    }

    public function getCertificate(): Certificate
    {
        return $this->certificate;
    }
}
