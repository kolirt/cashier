<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\Fiscal;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\Privat24ClientInterface;
use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Read-only Privat24 balances / statements for a register. Results are cached
 * ~15 min. Requires the Fiscal `view` grant (registers are global).
 */
final readonly class Privat24Controller
{
    private const CACHE_TTL = 900;

    public function __construct(
        private PermissionCheckerInterface $permissions,
        private CashRegisterRepositoryInterface $registers,
        private Privat24ClientInterface $client,
    ) {}

    public function balances(Request $request, string $register)
    {
        $model = $this->resolve($request, $register);

        $data = Cache::remember(
            'privat24.balances.'.$register,
            self::CACHE_TTL,
            fn () => $this->client->getBalances($model->getPrivat24Config() ?? []),
        );

        return api()->success()->setData($data)->render();
    }

    public function transactions(Request $request, string $register)
    {
        $model = $this->resolve($request, $register);

        $filter = $request->only(['startDate', 'endDate', 'limit']);

        $data = Cache::remember(
            'privat24.transactions.'.$register.'.'.md5(json_encode($filter)),
            self::CACHE_TTL,
            fn () => $this->client->getTransactions($model->getPrivat24Config() ?? [], $filter),
        );

        return api()->success()->setData($data)->render();
    }

    private function resolve(Request $request, string $register): CashRegister
    {
        $this->permissions->ensure(
            CrmUserId::fromBinary($request->user()->getKey()),
            PermissionSection::Fiscal,
            PermissionAction::View,
        );

        $entity = $this->registers->find(CashRegisterId::fromString($register));

        if (is_null($entity)) {
            throw EntityNotFoundException::create('CashRegister', $register);
        }

        if (!$entity->hasPrivat24()) {
            throw ValidationException::withMessages([
                'register' => __('fiscal.privat24_not_configured'),
            ]);
        }

        return $entity;
    }
}
