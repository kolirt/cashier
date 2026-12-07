<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Fiscal;

use App\Application\Contexts\Crm\Fiscal\CreateCashRegister\CreateCashRegisterUseCase;
use App\Application\Contexts\Crm\Fiscal\DeleteCashRegister\DeleteCashRegisterInput;
use App\Application\Contexts\Crm\Fiscal\DeleteCashRegister\DeleteCashRegisterUseCase;
use App\Application\Contexts\Crm\Fiscal\GetCashRegister\GetCashRegisterInput;
use App\Application\Contexts\Crm\Fiscal\GetCashRegister\GetCashRegisterUseCase;
use App\Application\Contexts\Crm\Fiscal\ListCashRegisters\ListCashRegistersUseCase;
use App\Application\Contexts\Crm\Fiscal\ToggleCashRegisterActive\ToggleCashRegisterActiveInput;
use App\Application\Contexts\Crm\Fiscal\ToggleCashRegisterActive\ToggleCashRegisterActiveUseCase;
use App\Application\Contexts\Crm\Fiscal\UpdateCashRegister\UpdateCashRegisterUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal\ListCashRegistersRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal\StoreCashRegisterRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal\UpdateCashRegisterRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class CashRegisterController
{
    public function index(ListCashRegistersRequest $request, ListCashRegistersUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(Request $request, string $cashRegister, GetCashRegisterUseCase $useCase)
    {
        $response = $useCase->execute(new GetCashRegisterInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $cashRegister,
        ));

        return api()->success()->setData($response->toArray())->render();
    }

    public function store(StoreCashRegisterRequest $request, CreateCashRegisterUseCase $useCase)
    {
        $response = $useCase->execute($request->toInput());

        return api()->success(201)->setData($response->toArray())->render();
    }

    public function update(UpdateCashRegisterRequest $request, string $cashRegister, UpdateCashRegisterUseCase $useCase)
    {
        $response = $useCase->execute($request->toInput());

        return api()->success()->setData($response->toArray())->render();
    }

    public function destroy(Request $request, string $cashRegister, DeleteCashRegisterUseCase $useCase)
    {
        $useCase->execute(new DeleteCashRegisterInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $cashRegister,
        ));

        return api()->success()->setDescription('Cash register deleted')->render();
    }

    public function toggleActive(Request $request, string $cashRegister, ToggleCashRegisterActiveUseCase $useCase)
    {
        $response = $useCase->execute(new ToggleCashRegisterActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $cashRegister,
        ));

        return api()->success()->setData($response->toArray())->render();
    }
}
