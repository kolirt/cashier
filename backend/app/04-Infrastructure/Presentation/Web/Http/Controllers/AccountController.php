<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Http\Controllers;

use App\Application\Contexts\Web\Account\GetBalances\GetBalancesUseCase;
use App\Application\Contexts\Web\Account\GetCertificates\GetCertificatesUseCase;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class AccountController
{
    public function balances(Request $request, GetBalancesUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($this->clientId($request)))
            ->render();
    }

    public function certificates(Request $request, GetCertificatesUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($this->clientId($request)))
            ->render();
    }

    private function clientId(Request $request): string
    {
        return Ulid::fromBinary($request->user()->getKey())->getValueAsString();
    }
}
