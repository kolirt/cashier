<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Loyalty;

use App\Application\Contexts\Crm\Loyalty\CreditClientBalance\CreditClientBalanceInput;
use App\Application\Contexts\Crm\Loyalty\CreditClientBalance\CreditClientBalanceUseCase;
use App\Application\Contexts\Crm\Loyalty\DebitClientBalance\DebitClientBalanceInput;
use App\Application\Contexts\Crm\Loyalty\DebitClientBalance\DebitClientBalanceUseCase;
use App\Application\Contexts\Crm\Loyalty\ListClientTransactions\ListClientTransactionsQuery;
use App\Application\Contexts\Crm\Loyalty\ListClientTransactions\ListClientTransactionsUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Loyalty\BalanceOperationRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Loyalty\ListClientTransactionsRequest;
use App\Shared\ValueObjects\Ulid;

final readonly class ClientBalanceController
{
    public function credit(
        BalanceOperationRequest $request,
        string $client,
        string $balanceType,
        CreditClientBalanceUseCase $useCase,
    ) {
        $response = $useCase->execute(new CreditClientBalanceInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            clientId: $client,
            balanceTypeId: $balanceType,
            amount: (int) $request->validated('amount'),
            note: $request->validated('note'),
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function debit(
        BalanceOperationRequest $request,
        string $client,
        string $balanceType,
        DebitClientBalanceUseCase $useCase,
    ) {
        $response = $useCase->execute(new DebitClientBalanceInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            clientId: $client,
            balanceTypeId: $balanceType,
            amount: (int) $request->validated('amount'),
            note: $request->validated('note'),
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function transactions(
        ListClientTransactionsRequest $request,
        string $client,
        ListClientTransactionsUseCase $useCase,
    ) {
        $response = $useCase->execute(ListClientTransactionsQuery::fromArray([
            ...$request->validated(),
            'actingUserId' => Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            'clientId' => $client,
        ]));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
