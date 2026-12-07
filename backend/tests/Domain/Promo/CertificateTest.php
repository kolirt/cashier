<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\Entities\Certificate\Contexts\CertificateCrmContext;
use App\Domain\Promo\Entities\Certificate\Enums\CertificateStatus;
use App\Domain\Promo\Entities\Certificate\Events\CertificateWasRedeemed;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;

function makeCertificate(?DateTimeImmutable $expiresAt = null): Certificate
{
    return Certificate::create(
        regionId: RegionId::generate(),
        clientId: null,
        code: CertificateCode::fromString('GIFT-1000'),
        nominal: Cents::fromInt(100000),
        expiresAt: $expiresAt,
    );
}

it('issues a certificate with the balance equal to the nominal', function () {
    $certificate = makeCertificate();

    expect($certificate->getBalance()->getValue())->toBe(100000)
        ->and($certificate->getStatus())->toBe(CertificateStatus::Active);
});

it('redeems a partial amount and keeps the certificate active', function () {
    $certificate = makeCertificate();

    (new CertificateCrmContext($certificate))->redeem(Cents::fromInt(30000), new DateTimeImmutable);

    expect($certificate->getBalance()->getValue())->toBe(70000)
        ->and($certificate->getStatus())->toBe(CertificateStatus::Active)
        ->and($certificate->releaseEvents()[0])->toBeInstanceOf(CertificateWasRedeemed::class);
});

it('marks a fully spent certificate as redeemed', function () {
    $certificate = makeCertificate();

    (new CertificateCrmContext($certificate))->redeem(Cents::fromInt(100000), new DateTimeImmutable);

    expect($certificate->getBalance()->getValue())->toBe(0)
        ->and($certificate->getStatus())->toBe(CertificateStatus::Redeemed);
});

it('rejects redeeming more than the balance', function () {
    $certificate = makeCertificate();

    (new CertificateCrmContext($certificate))->redeem(Cents::fromInt(100001), new DateTimeImmutable);
})->throws(DomainException::class);

it('rejects redeeming an expired certificate', function () {
    $certificate = makeCertificate(new DateTimeImmutable('-1 day'));

    (new CertificateCrmContext($certificate))->redeem(Cents::fromInt(1000), new DateTimeImmutable);
})->throws(DomainException::class);

it('toggles between active and disabled but never out of redeemed', function () {
    $certificate = makeCertificate();

    (new CertificateCrmContext($certificate))->toggleActive();

    expect($certificate->getStatus())->toBe(CertificateStatus::Disabled);

    (new CertificateCrmContext($certificate))->toggleActive();

    expect($certificate->getStatus())->toBe(CertificateStatus::Active);

    (new CertificateCrmContext($certificate))->redeem(Cents::fromInt(100000), new DateTimeImmutable);

    expect(fn () => (new CertificateCrmContext($certificate))->toggleActive())
        ->toThrow(DomainException::class);
});

it('rejects a certificate with a zero nominal', function () {
    Certificate::create(
        regionId: RegionId::generate(),
        clientId: null,
        code: CertificateCode::fromString('GIFT-0'),
        nominal: Cents::fromInt(0),
        expiresAt: null,
    );
})->throws(DomainException::class);
