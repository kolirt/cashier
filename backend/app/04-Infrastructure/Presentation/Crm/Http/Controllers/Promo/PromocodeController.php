<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Promo;

use App\Application\Contexts\Crm\Promo\CreatePromocode\CreatePromocodeUseCase;
use App\Application\Contexts\Crm\Promo\DeletePromocode\DeletePromocodeInput;
use App\Application\Contexts\Crm\Promo\DeletePromocode\DeletePromocodeUseCase;
use App\Application\Contexts\Crm\Promo\GetPromocode\GetPromocodeInput;
use App\Application\Contexts\Crm\Promo\GetPromocode\GetPromocodeUseCase;
use App\Application\Contexts\Crm\Promo\ListPromocodes\ListPromocodesUseCase;
use App\Application\Contexts\Crm\Promo\TogglePromocodeActive\TogglePromocodeActiveInput;
use App\Application\Contexts\Crm\Promo\TogglePromocodeActive\TogglePromocodeActiveUseCase;
use App\Application\Contexts\Crm\Promo\UpdatePromocode\UpdatePromocodeUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\ListPromocodesRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\StorePromocodeRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\UpdatePromocodeRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class PromocodeController
{
    public function index(
        ListPromocodesRequest $request,
        ListPromocodesUseCase $useCase,
    ) {
        $data = $useCase->execute($request->toQuery())->toArray();

        return api()
            ->success()
            ->setData($data)
            ->render();
    }

    public function show(
        Request $request,
        string $promocode,
        GetPromocodeUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetPromocodeInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $promocode,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StorePromocodeRequest $request,
        CreatePromocodeUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdatePromocodeRequest $request,
        string $promocode,
        UpdatePromocodeUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $promocode,
        DeletePromocodeUseCase $useCase,
    ) {
        $useCase->execute(new DeletePromocodeInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $promocode,
        ));

        return api()
            ->success()
            ->setDescription('Promocode deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $promocode,
        TogglePromocodeActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new TogglePromocodeActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $promocode,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
