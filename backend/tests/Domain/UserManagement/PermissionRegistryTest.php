<?php

declare(strict_types=1);

use App\Domain\UserManagement\Permissions\PermissionRegistry;

it('exposes full CRUD for standard sections and view/use for the call-center', function () {
    $grouped = PermissionRegistry::grouped();

    expect($grouped['users'])->toBe(['view', 'create', 'update', 'delete'])
        ->and($grouped['catalog'])->toBe(['view', 'create', 'update', 'delete'])
        ->and($grouped['call-center'])->toBe(['view', 'use'])
        ->and($grouped['orders'])->toBe(['view']);
});

it('lists 59 permissions across all sections', function () {
    // 14 CRUD sections * 4 + call-center * 2 + orders (view only) * 1 = 59
    expect(PermissionRegistry::all())->toHaveCount(59);
});
