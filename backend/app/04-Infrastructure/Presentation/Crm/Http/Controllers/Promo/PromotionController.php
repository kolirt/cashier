<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Promo;

use App\Application\Contexts\Crm\Promo\CreatePromotion\CreatePromotionUseCase;
use App\Application\Contexts\Crm\Promo\DeletePromotion\DeletePromotionInput;
use App\Application\Contexts\Crm\Promo\DeletePromotion\DeletePromotionUseCase;
use App\Application\Contexts\Crm\Promo\GetPromotion\GetPromotionInput;
use App\Application\Contexts\Crm\Promo\GetPromotion\GetPromotionUseCase;
use App\Application\Contexts\Crm\Promo\ListPromotions\ListPromotionsUseCase;
use App\Application\Contexts\Crm\Promo\TogglePromotionActive\TogglePromotionActiveInput;
use App\Application\Contexts\Crm\Promo\TogglePromotionActive\TogglePromotionActiveUseCase;
use App\Application\Contexts\Crm\Promo\UpdatePromotion\UpdatePromotionUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\ListPromotionsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\StorePromotionRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\Promo\UpdatePromotionRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class PromotionController
{
    public function index(
        ListPromotionsRequest $request,
        ListPromotionsUseCase $useCase,
    ) {
        $data = $useCase->execute($request->toQuery())->toArray();

        return api()
            ->success()
            ->setData($data)
            ->render();
    }

    public function show(
        Request $request,
        string $promotion,
        GetPromotionUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetPromotionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $promotion,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StorePromotionRequest $request,
        CreatePromotionUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdatePromotionRequest $request,
        string $promotion,
        UpdatePromotionUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $promotion,
        DeletePromotionUseCase $useCase,
    ) {
        $useCase->execute(new DeletePromotionInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $promotion,
        ));

        return api()
            ->success()
            ->setDescription('Promotion deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $promotion,
        TogglePromotionActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new TogglePromotionActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $promotion,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
