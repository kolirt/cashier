<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Http\Controllers;

use App\Application\Contexts\Web\Storefront\CalcDelivery\CalcDeliveryUseCase;
use App\Application\Contexts\Web\Storefront\GetCatalog\GetCatalogUseCase;
use App\Application\Contexts\Web\Storefront\GetConfig\GetConfigUseCase;
use App\Application\Contexts\Web\Storefront\GetPage\GetPageUseCase;
use Illuminate\Http\Request;

final readonly class StorefrontController
{
    public function config(Request $request, GetConfigUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($request->attributes->get('shopId')))
            ->render();
    }

    public function catalog(Request $request, GetCatalogUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($request->attributes->get('shopId')))
            ->render();
    }

    public function page(Request $request, string $key, GetPageUseCase $useCase)
    {
        return api()
            ->success()
            ->setData($useCase->execute($request->attributes->get('shopId'), $key)->toArray())
            ->render();
    }

    public function deliveryCalc(Request $request, CalcDeliveryUseCase $useCase)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'subtotal' => ['nullable', 'integer', 'min:0'],
        ]);

        return api()
            ->success()
            ->setData($useCase->execute(
                $request->attributes->get('shopId'),
                (float) $data['lat'],
                (float) $data['lng'],
                (int) ($data['subtotal'] ?? 0),
            ))
            ->render();
    }
}
