<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\UserManagement;

use App\Application\Contexts\Crm\UserManagement\GetPermissionRegistry\GetPermissionRegistryInput;
use App\Application\Contexts\Crm\UserManagement\GetPermissionRegistry\GetPermissionRegistryUseCase;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class PermissionController
{
    public function index(
        Request $request,
        GetPermissionRegistryUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetPermissionRegistryInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
