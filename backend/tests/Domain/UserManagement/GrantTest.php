<?php

declare(strict_types=1);

use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Shared\ValueObjects\Ulid;

it('covers a scoped permission only for the matching section, action and shop', function () {
    $shopA = Ulid::generate();
    $shopB = Ulid::generate();

    $grant = Grant::create(
        CrmUserId::generate(),
        PermissionSection::Catalog,
        PermissionAction::View,
        ScopeType::Shop,
        $shopA,
    );

    expect($grant->covers(PermissionSection::Catalog, PermissionAction::View, $shopA, null))->toBeTrue()
        ->and($grant->covers(PermissionSection::Catalog, PermissionAction::View, $shopB, null))->toBeFalse()
        ->and($grant->covers(PermissionSection::Kitchens, PermissionAction::View, $shopA, null))->toBeFalse()
        ->and($grant->covers(PermissionSection::Catalog, PermissionAction::Update, $shopA, null))->toBeFalse()
        ->and($grant->covers(PermissionSection::Catalog, PermissionAction::View, null, null))->toBeFalse();
});

it('covers a region-scoped permission only for the matching region', function () {
    $region = Ulid::generate();
    $other = Ulid::generate();

    $grant = Grant::create(
        CrmUserId::generate(),
        PermissionSection::Orders,
        PermissionAction::Update,
        ScopeType::Region,
        $region,
    );

    expect($grant->covers(PermissionSection::Orders, PermissionAction::Update, null, $region))->toBeTrue()
        ->and($grant->covers(PermissionSection::Orders, PermissionAction::Update, null, $other))->toBeFalse();
});

it('covers every scope for an all-scoped grant', function () {
    $grant = Grant::create(
        CrmUserId::generate(),
        PermissionSection::Users,
        PermissionAction::View,
        ScopeType::All,
        null,
    );

    expect($grant->covers(PermissionSection::Users, PermissionAction::View, null, null))->toBeTrue()
        ->and($grant->covers(PermissionSection::Users, PermissionAction::View, Ulid::generate(), null))->toBeTrue();
});

it('rejects an all-scoped grant carrying a scope id', function () {
    Grant::create(
        CrmUserId::generate(),
        PermissionSection::Users,
        PermissionAction::View,
        ScopeType::All,
        Ulid::generate(),
    );
})->throws(DomainException::class);
