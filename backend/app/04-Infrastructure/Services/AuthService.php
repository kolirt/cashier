<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contexts\Crm\Auth\Shared\AuthUserResponse;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Services\AuthServiceInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;

final readonly class AuthService implements AuthServiceInterface
{
    public function __construct(
        private AuthFactory $auth,
        private CrmUserGrantRepositoryInterface $grants,
    ) {}

    public function attempt(string $email, string $password): bool
    {
        $attempted = $this->guard()->attempt([
            'email' => $email,
            'password' => $password,
        ]);

        if (!$attempted) {
            return false;
        }

        session()->regenerate();

        return true;
    }

    public function user(): ?AuthUserResponse
    {
        $user = $this->guard()->user();

        if (!$user instanceof User) {
            return null;
        }

        $userId = CrmUserId::fromBinary($user->getKey());

        return new AuthUserResponse(
            id: $userId->getValueAsString(),
            name: $user->name,
            email: $user->email,
            isAdmin: (bool) $user->is_admin,
            isActive: (bool) $user->is_active,
            softphoneLogin: $user->softphone_login,
            grants: array_map(
                fn (Grant $grant) => [
                    'section' => $grant->section->getValue(),
                    'action' => $grant->action->getValue(),
                    'scope' => $grant->scopeType->getValue(),
                    'scopeId' => $grant->scopeId?->getValueAsString(),
                ],
                $this->grants->findForUser($userId),
            ),
        );
    }

    public function logout(): void
    {
        $this->guard()->logout();

        session()->invalidate();
        session()->regenerateToken();
    }

    private function guard(): StatefulGuard
    {
        return $this->auth->guard(config('auth.defaults.guard'));
    }
}
