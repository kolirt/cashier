<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Core\Http\Middleware;

use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful as SanctumStateful;

final class EnsureFrontendRequestsAreStateful extends SanctumStateful
{
    protected function configureSecureCookieSessions(): void
    {
        if (isDev()) {
            config([
                'session.http_only' => true,
                'session.same_site' => 'none',
                'session.secure' => true,
            ]);
        } else {
            config([
                'session.http_only' => true,
                'session.same_site' => 'lax',
            ]);
        }
    }
}
