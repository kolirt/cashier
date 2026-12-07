<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use RuntimeException;

/**
 * Raised by permission guards when the acting user lacks the required
 * permission (optionally within a shop/region scope). Mapped to HTTP 403 in
 * bootstrap/app.php.
 */
class PermissionDeniedException extends RuntimeException
{
    public static function forSection(string $section, string $action, ?string $scope = null): self
    {
        $target = is_null($scope)
            ? "{$section}.{$action}"
            : "{$section}.{$action} (scope: {$scope})";

        return new self("You are not allowed to perform {$target}.");
    }
}
