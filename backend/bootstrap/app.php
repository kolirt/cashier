<?php

declare(strict_types=1);

use App\Infrastructure\Presentation\Core\Http\Middleware\EnsureFrontendRequestsAreStateful;
use App\Infrastructure\Presentation\Core\Http\Middleware\GuardEnum;
use App\Infrastructure\Presentation\Core\Http\Middleware\SetGuardMiddleware;
use App\Infrastructure\Presentation\Web\Http\Middleware\ShopByHostMiddleware;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\Exceptions\PermissionDeniedException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        channels: __DIR__.'/../app/04-Infrastructure/Broadcasting/channels.php',
        then: function () {
            Route::group([], base_path('app/04-Infrastructure/Presentation/Core/routes.php'));

            Route::middleware(['guard:'.GuardEnum::Crm->value, 'api'])
                ->domain(config('app.url'))
                ->prefix('api/crm')
                ->group(base_path('app/04-Infrastructure/Presentation/Crm/routes.php'));

            // Storefront answers on any Host (`api.{shop-domain}`): the shop is
            // resolved from the Host by ShopByHostMiddleware, so the group is
            // NOT pinned to config('app.url').
            Route::middleware(['guard:'.GuardEnum::Web->value, 'api', ShopByHostMiddleware::class])
                ->prefix('api/web')
                ->group(base_path('app/04-Infrastructure/Presentation/Web/routes.php'));

            // Webhooks answer on any Host (payment providers post to the shop's
            // API domain), so the group is not pinned to config('app.url').
            Route::middleware(['api'])
                ->prefix('api/callback')
                ->group(base_path('app/04-Infrastructure/Presentation/Callback/routes.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group(
            group: 'api',
            middleware: [
                EnsureFrontendRequestsAreStateful::class,
            ],
        );

        $middleware->alias([
            'guard' => SetGuardMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e) {
            if (method_exists($e, 'getStatusCode')) {
                return match ($e->getStatusCode()) {
                    419 => api()
                        ->error(419)
                        ->setDescription('CSRF token mismatch. Please refresh and try again.')
                        ->render(),

                    429 => api()
                        ->error(429)
                        ->setDescription(__('messages.too_many_requests', [
                            'seconds' => $e->getHeaders()['Retry-After'],
                        ]))
                        ->render(),

                    503 => api()
                        ->error(503)
                        ->setDescription('Service is currently unavailable. Please try again later.')
                        ->render(),

                    default => api()->error($e->getStatusCode())->render(),
                };
            } elseif (
                $e instanceof AuthenticationException
            ) {
                return api()
                    ->error(401)
                    ->setDescription('Unauthenticated')
                    ->render();
            } elseif (
                $e instanceof PermissionDeniedException
            ) {
                return api()
                    ->error(403)
                    ->setDescription($e->getMessage())
                    ->render();
            } elseif (
                $e instanceof EntityNotFoundException
            ) {
                return api()
                    ->error(404)
                    ->setDescription($e->getMessage())
                    ->render();
            } elseif (
                $e instanceof DomainException
            ) {
                return api()
                    ->error()
                    ->setDescription($e->getMessage())
                    ->render();
            } elseif (
                $e instanceof ValidationException
            ) {
                return api()
                    ->error(422)
                    ->setErrors($e->errors())
                    ->render();
            } /*else {
                return api()
                    ->error(500)
                    ->setDescription('An unexpected error occurred. Please try again later.')
                    ->render();
            }*/
        });
    })
    ->create()
    ->useAppPath(dirname(__DIR__).'/app/04-Infrastructure');
