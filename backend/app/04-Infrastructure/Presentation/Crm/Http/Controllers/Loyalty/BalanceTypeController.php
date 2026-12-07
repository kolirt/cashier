<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Loyalty;

use App\Application\Contexts\Crm\Loyalty\CreateBalanceType\CreateBalanceTypeUseCase;
use App\Application\Contexts\Crm\Loyalty\DeleteBalanceType\DeleteBalanceTypeInput;
use App\Application\Contexts\Crm\Loyalty\DeleteBalanceType\DeleteBalanceTypeUseCase;
use App\Application\Contexts\Crm\Loyalty\GetBalanceType\GetBalanceTypeInput;
use App\Application\Contexts\Crm\Loyalty\GetBalanceType\GetBalanceTypeUseCase;
use App\Application\Contexts\Crm\Loyalty\ListBalanceTypes\ListBalanceTypesUseCase;
use App\Application\Contexts\Crm\Loyalty\ToggleBalanceTypeActive\ToggleBalanceTypeActiveInput;
use App\Application\Contexts\Crm\Loyalty\ToggleBalanceTypeActive\ToggleBalanceTypeActiveUseCase;
use App\Application\Contexts\Crm\Loyalty\UpdateBalanceType\UpdateBalanceTypeUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Loyalty\ListBalanceTypesRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Loyalty\StoreBalanceTypeRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Loyalty\UpdateBalanceTypeRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class BalanceTypeController
{
    public function index(
        ListBalanceTypesRequest $request,
        ListBalanceTypesUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $balanceType,
        GetBalanceTypeUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetBalanceTypeInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $balanceType,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreBalanceTypeRequest $request,
        CreateBalanceTypeUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateBalanceTypeRequest $request,
        string $balanceType,
        UpdateBalanceTypeUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $balanceType,
        DeleteBalanceTypeUseCase $useCase,
    ) {
        $useCase->execute(new DeleteBalanceTypeInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $balanceType,
        ));

        return api()
            ->success()
            ->setDescription('Balance type deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $balanceType,
        ToggleBalanceTypeActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleBalanceTypeActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $balanceType,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
