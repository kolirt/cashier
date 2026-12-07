<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers\UserManagement;

use App\Application\Contexts\Crm\UserManagement\CreateCrmUser\CreateCrmUserUseCase;
use App\Application\Contexts\Crm\UserManagement\DeleteCrmUser\DeleteCrmUserInput;
use App\Application\Contexts\Crm\UserManagement\DeleteCrmUser\DeleteCrmUserUseCase;
use App\Application\Contexts\Crm\UserManagement\GetCrmUser\GetCrmUserInput;
use App\Application\Contexts\Crm\UserManagement\GetCrmUser\GetCrmUserUseCase;
use App\Application\Contexts\Crm\UserManagement\GetCrmUserGrants\GetCrmUserGrantsInput;
use App\Application\Contexts\Crm\UserManagement\GetCrmUserGrants\GetCrmUserGrantsUseCase;
use App\Application\Contexts\Crm\UserManagement\ListCrmUsers\ListCrmUsersUseCase;
use App\Application\Contexts\Crm\UserManagement\ToggleCrmUserActive\ToggleCrmUserActiveInput;
use App\Application\Contexts\Crm\UserManagement\ToggleCrmUserActive\ToggleCrmUserActiveUseCase;
use App\Application\Contexts\Crm\UserManagement\UpdateCrmUser\UpdateCrmUserUseCase;
use App\Application\Contexts\Crm\UserManagement\UpdateCrmUserGrants\UpdateCrmUserGrantsUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement\ListCrmUsersRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement\StoreCrmUserRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement\UpdateCrmUserGrantsRequest;
use App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement\UpdateCrmUserRequest;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;

final readonly class UserController
{
    public function index(
        ListCrmUsersRequest $request,
        ListCrmUsersUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toQuery());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function show(
        Request $request,
        string $user,
        GetCrmUserUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetCrmUserInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $user,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function store(
        StoreCrmUserRequest $request,
        CreateCrmUserUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success(201)
            ->setData($response->toArray())
            ->render();
    }

    public function update(
        UpdateCrmUserRequest $request,
        string $user,
        UpdateCrmUserUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function destroy(
        Request $request,
        string $user,
        DeleteCrmUserUseCase $useCase,
    ) {
        $useCase->execute(new DeleteCrmUserInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $user,
        ));

        return api()
            ->success()
            ->setDescription('User deleted')
            ->render();
    }

    public function toggleActive(
        Request $request,
        string $user,
        ToggleCrmUserActiveUseCase $useCase,
    ) {
        $response = $useCase->execute(new ToggleCrmUserActiveInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            id: $user,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function grants(
        Request $request,
        string $user,
        GetCrmUserGrantsUseCase $useCase,
    ) {
        $response = $useCase->execute(new GetCrmUserGrantsInput(
            actingUserId: Ulid::fromBinary($request->user()->getKey())->getValueAsString(),
            userId: $user,
        ));

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function updateGrants(
        UpdateCrmUserGrantsRequest $request,
        string $user,
        UpdateCrmUserGrantsUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }
}
