<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Permissions;

enum PermissionSection: string
{
    case Users = 'users';
    case Shops = 'shops';
    case Regions = 'regions';
    case Kitchens = 'kitchens';
    case Zones = 'zones';
    case DeliveryMethods = 'delivery-methods';
    case PaymentMethods = 'payment-methods';
    case Catalog = 'catalog';
    case Promo = 'promo';
    case Content = 'content';
    case Clients = 'clients';
    case Loyalty = 'loyalty';
    case Orders = 'orders';
    case Fiscal = 'fiscal';
    case CallCenter = 'call-center';
    case Settings = 'settings';

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * The actions this section exposes. Most sections are full CRUD; the
     * call-center is a capability the operator uses, not a CRUD resource.
     *
     * @return list<PermissionAction>
     */
    public function actions(): array
    {
        return match ($this) {
            self::CallCenter => [PermissionAction::View, PermissionAction::Use],
            // The order board is read-only in this stage — view only.
            self::Orders => [PermissionAction::View],
            default => [
                PermissionAction::View,
                PermissionAction::Create,
                PermissionAction::Update,
                PermissionAction::Delete,
            ],
        };
    }

    public function hasAction(PermissionAction $action): bool
    {
        return in_array($action, $this->actions(), true);
    }
}
