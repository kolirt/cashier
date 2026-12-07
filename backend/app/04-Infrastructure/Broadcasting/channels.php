<?php

declare(strict_types=1);

use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Support\Facades\Broadcast;

// Operators' order board — per-shop private channel. A CRM user may subscribe
// when they are allowed to view orders for that shop (admins and shop/region
// grants alike). Authenticated through the `crm` guard.
Broadcast::channel('orders.shop.{shopId}', function ($user, string $shopId) {
    return app(PermissionCheckerInterface::class)->can(
        CrmUserId::fromBinary($user->getKey()),
        PermissionSection::Orders,
        PermissionAction::View,
        scopeShopId: Ulid::fromString($shopId),
    );
}, ['guards' => ['crm']]);

// Operator workstation — per-operator private call channel. A CRM user may
// subscribe only to the channel that matches their own softphone login, so an
// incoming call is delivered to the operator handling that ATS line and nobody
// else. Authenticated through the `crm` guard.
Broadcast::channel('call-center.{login}', function ($user, string $login) {
    return !is_null($user->softphone_login) && $user->softphone_login === $login;
}, ['guards' => ['crm']]);
