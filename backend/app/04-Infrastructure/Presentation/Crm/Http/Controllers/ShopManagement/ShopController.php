<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\ShopManagement;

use App\Application\Contexts\Crm\ShopManagement\CreateShop\CreateShopUseCase;
use App\Application\Contexts\Crm\ShopManagement\DeleteShop\DeleteShopInput;
use App\Application\Contexts\Crm\ShopManagement\DeleteShop\DeleteShopUseCase;
use App\Application\Contexts\Crm\ShopManagement\GetShop\GetShopInput;
use App\Application\Contexts\Crm\ShopManagement\GetShop\GetShopUseCase;
use App\Application\Contexts\Crm\ShopManagement\ListShops\ListShopsUseCase;
use App\Application\Contexts\Crm\ShopManagement\ToggleShopActive\ToggleShopActiveInput;
use App\Application\Contexts\Crm\ShopManagement\ToggleShopActive\ToggleShopActiveUseCase;
use App\Application\Contexts\Crm\ShopManagement\UpdateShop\UpdateShopUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\ListShopsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\StoreShopRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\ShopManagement\UpdateShopRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class ShopController
{
    public function index(
        ListShopsRequest $request,
        ListShopsUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $shop,
        GetShopUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetShopInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $shop,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreShopRequest $request,
        CreateShopUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateShopRequest $request,
        string $shop,
        UpdateShopUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $shop,
        DeleteShopUseCase $useCase,
    ) {
        $useCase->execute(new DeleteShopInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $shop,
        ));

        return api()
            ->success()
            ->setDescription('Shop deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $shop,
        ToggleShopActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleShopActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $shop,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
