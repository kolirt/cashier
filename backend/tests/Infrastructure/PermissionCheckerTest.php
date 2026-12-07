<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\Exceptions\PermissionDeniedException;
use App\Shared\ValueObjects\Ulid;

beforeEach(function () {
    $this->shopA = Ulid::generate();
    $this->shopB = Ulid::generate();
    $this->checker = app(PermissionCheckerInterface::class);
    $this->grants = app(CrmUserGrantRepositoryInterface::class);
});

function grantCatalogViewOnShop(User $user, Ulid $shop): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    test()->grants->replaceForUser($id, [
        Grant::create($id, PermissionSection::Catalog, PermissionAction::View, ScopeType::Shop, $shop),
    ]);
}

it('allows a scoped grant on its own shop but denies other sections and shops', function () {
    $user = User::factory()->create();
    grantCatalogViewOnShop($user, $this->shopA);

    $id = CrmUserId::fromBinary($user->getKey());

    expect($this->checker->can($id, PermissionSection::Catalog, PermissionAction::View, $this->shopA))->toBeTrue()
        ->and($this->checker->can($id, PermissionSection::Kitchens, PermissionAction::View, $this->shopA))->toBeFalse()
        ->and($this->checker->can($id, PermissionSection::Catalog, PermissionAction::View, $this->shopB))->toBeFalse();
});

it('throws PermissionDeniedException from ensure when denied', function () {
    $user = User::factory()->create();
    grantCatalogViewOnShop($user, $this->shopA);

    $this->checker->ensure(
        CrmUserId::fromBinary($user->getKey()),
        PermissionSection::Catalog,
        PermissionAction::View,
        $this->shopB,
    );
})->throws(PermissionDeniedException::class);

it('allows everything for the main admin', function () {
    $admin = User::factory()->admin()->create();
    $id = CrmUserId::fromBinary($admin->getKey());

    expect($this->checker->can($id, PermissionSection::Kitchens, PermissionAction::Delete, $this->shopB))->toBeTrue()
        ->and($this->checker->can($id, PermissionSection::Users, PermissionAction::Create))->toBeTrue();
});

it('denies a deactivated user even with a matching grant', function () {
    $user = User::factory()->inactive()->create();
    grantCatalogViewOnShop($user, $this->shopA);

    expect($this->checker->can(
        CrmUserId::fromBinary($user->getKey()),
        PermissionSection::Catalog,
        PermissionAction::View,
        $this->shopA,
    ))->toBeFalse();
});
