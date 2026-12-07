<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Aggregators;

use App\Application\Contexts\Crm\Aggregators\GetShopSetting\GetShopAggregatorSettingInput;
use App\Application\Contexts\Crm\Aggregators\GetShopSetting\GetShopAggregatorSettingUseCase;
use App\Application\Contexts\Crm\Aggregators\UpdateShopSetting\UpdateShopAggregatorSettingUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Aggregators\UpdateShopAggregatorSettingRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class ShopAggregatorSettingController
{
    public function show(
        Request $request,
        string $shop,
        GetShopAggregatorSettingUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetShopAggregatorSettingInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            shopId: $shop,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateShopAggregatorSettingRequest $request,
        string $shop,
        UpdateShopAggregatorSettingUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput($shop));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
