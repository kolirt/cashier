<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Http\Middleware;

use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use Closure;
use DomainException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Resolves the storefront shop from the request Host. The storefront answers
 * on `api.{shop-domain}` (and the bare `{shop-domain}` too); the `api.` prefix
 * is stripped before the shop is looked up by its stored domain. The resolved
 * shop is stashed on the request attributes for the controllers.
 */
final class ShopByHostMiddleware
{
    public function __construct(
        private readonly ShopRepositoryInterface $shops,
    ) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $host = $request->getHost();

        if (str_starts_with($host, 'api.')) {
            $host = substr($host, 4);
        }

        $shop = $this->resolve($host);

        if (is_null($shop) || !$shop->getIsActive()->getValue()) {
            throw new NotFoundHttpException('Shop not found for host '.$request->getHost().'.');
        }

        $request->attributes->set('shop', $shop);
        $request->attributes->set('shopId', $shop->getId()->getValueAsString());

        return $next($request);
    }

    private function resolve(string $host): ?Shop
    {
        try {
            $domain = ShopDomain::fromString($host);
        } catch (DomainException) {
            return null;
        }

        return $this->shops->findByDomain($domain);
    }
}
