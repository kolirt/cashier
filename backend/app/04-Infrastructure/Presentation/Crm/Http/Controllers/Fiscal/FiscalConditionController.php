<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Fiscal;

use App\Application\Contexts\Crm\Fiscal\CreateFiscalCondition\CreateFiscalConditionUseCase;
use App\Application\Contexts\Crm\Fiscal\DeleteFiscalCondition\DeleteFiscalConditionInput;
use App\Application\Contexts\Crm\Fiscal\DeleteFiscalCondition\DeleteFiscalConditionUseCase;
use App\Application\Contexts\Crm\Fiscal\GetFiscalCondition\GetFiscalConditionInput;
use App\Application\Contexts\Crm\Fiscal\GetFiscalCondition\GetFiscalConditionUseCase;
use App\Application\Contexts\Crm\Fiscal\ListFiscalConditions\ListFiscalConditionsUseCase;
use App\Application\Contexts\Crm\Fiscal\UpdateFiscalCondition\UpdateFiscalConditionUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal\ListFiscalConditionsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal\StoreFiscalConditionRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Fiscal\UpdateFiscalConditionRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class FiscalConditionController
{
    public function index(ListFiscalConditionsRequest $request, ListFiscalConditionsUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(Request $request, string $fiscalCondition, GetFiscalConditionUseCase $useCase)
    {
        $response = $useCase->execute(new GetFiscalConditionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $fiscalCondition,
        ));

        return api()->success()->setData($response->toArray())->render();
    }

    public function store(StoreFiscalConditionRequest $request, CreateFiscalConditionUseCase $useCase)
    {
        $response = $useCase->execute($request->toInput());

        return api()->success(201)->setData($response->toArray())->render();
    }

    public function update(UpdateFiscalConditionRequest $request, string $fiscalCondition, UpdateFiscalConditionUseCase $useCase)
    {
        $response = $useCase->execute($request->toInput());

        return api()->success()->setData($response->toArray())->render();
    }

    public function destroy(Request $request, string $fiscalCondition, DeleteFiscalConditionUseCase $useCase)
    {
        $useCase->execute(new DeleteFiscalConditionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $fiscalCondition,
        ));

        return api()->success()->setDescription('Fiscal condition deleted')->render();
    }
}
