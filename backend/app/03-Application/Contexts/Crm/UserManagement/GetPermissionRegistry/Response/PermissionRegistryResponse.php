<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\GetPermissionRegistry\Response;

use App\Domain\UserManagement\Permissions\PermissionRegistry;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Shared\DTOs\DtoResponse;

final readonly class PermissionRegistryResponse extends DtoResponse
{
    public static function build(): self
    {
        return new self;
    }

    public function toArray(): array
    {
        $sections = [];

        foreach (PermissionRegistry::grouped() as $section => $actions) {
            $sections[] = [
                'section' => $section,
                'actions' => $actions,
            ];
        }

        return [
            'sections' => $sections,
            'scopes' => array_map(
                fn (ScopeType $scope) => $scope->getValue(),
                ScopeType::cases(),
            ),
        ];
    }
}
