<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Promo;

use App\Application\Contexts\Crm\Promo\CreateCertificate\CreateCertificateUseCase;
use App\Application\Contexts\Crm\Promo\DeleteCertificate\DeleteCertificateInput;
use App\Application\Contexts\Crm\Promo\DeleteCertificate\DeleteCertificateUseCase;
use App\Application\Contexts\Crm\Promo\GetCertificate\GetCertificateInput;
use App\Application\Contexts\Crm\Promo\GetCertificate\GetCertificateUseCase;
use App\Application\Contexts\Crm\Promo\ListCertificates\ListCertificatesUseCase;
use App\Application\Contexts\Crm\Promo\ToggleCertificateActive\ToggleCertificateActiveInput;
use App\Application\Contexts\Crm\Promo\ToggleCertificateActive\ToggleCertificateActiveUseCase;
use App\Application\Contexts\Crm\Promo\UpdateCertificate\UpdateCertificateUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\ListCertificatesRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\StoreCertificateRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\UpdateCertificateRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class CertificateController
{
    public function index(
        ListCertificatesRequest $request,
        ListCertificatesUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $certificate,
        GetCertificateUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetCertificateInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $certificate,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreCertificateRequest $request,
        CreateCertificateUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateCertificateRequest $request,
        string $certificate,
        UpdateCertificateUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $certificate,
        DeleteCertificateUseCase $useCase,
    ) {
        $useCase->execute(new DeleteCertificateInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $certificate,
        ));

        return api()
            ->success()
            ->setDescription('Certificate deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $certificate,
        ToggleCertificateActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleCertificateActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $certificate,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
