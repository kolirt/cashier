<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Promo;

use App\Application\Contexts\Crm\Promo\CreateDiscount\CreateDiscountUseCase;
use App\Application\Contexts\Crm\Promo\DeleteDiscount\DeleteDiscountInput;
use App\Application\Contexts\Crm\Promo\DeleteDiscount\DeleteDiscountUseCase;
use App\Application\Contexts\Crm\Promo\GetDiscount\GetDiscountInput;
use App\Application\Contexts\Crm\Promo\GetDiscount\GetDiscountUseCase;
use App\Application\Contexts\Crm\Promo\ListDiscounts\ListDiscountsUseCase;
use App\Application\Contexts\Crm\Promo\ToggleDiscountActive\ToggleDiscountActiveInput;
use App\Application\Contexts\Crm\Promo\ToggleDiscountActive\ToggleDiscountActiveUseCase;
use App\Application\Contexts\Crm\Promo\UpdateDiscount\UpdateDiscountUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\ListDiscountsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\StoreDiscountRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\UpdateDiscountRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class DiscountController
{
    public function index(
        ListDiscountsRequest $request,
        ListDiscountsUseCase $useCase,
    ) {
        return api()
            ->success()
            ->setData($useCase->execute($request->toQuery())->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $discount,
        GetDiscountUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetDiscountInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $discount,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreDiscountRequest $request,
        CreateDiscountUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateDiscountRequest $request,
        string $discount,
        UpdateDiscountUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $discount,
        DeleteDiscountUseCase $useCase,
    ) {
        $useCase->execute(new DeleteDiscountInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $discount,
        ));

        return api()
            ->success()
            ->setDescription('Discount deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $discount,
        ToggleDiscountActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleDiscountActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $discount,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
