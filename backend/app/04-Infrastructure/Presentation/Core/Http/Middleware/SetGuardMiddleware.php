<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetGuardMiddleware
{
    public function handle(Request $request, Closure $next, ?string $guard = null): Response
    {
        if ($guard) {
            config(['auth.defaults.guard' => $guard]);
        }

        return $next($request);
    }
}
