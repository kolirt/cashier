<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Core\Http\Middleware;

enum GuardEnum: string
{
    case Web = 'web';
    case Crm = 'crm';
}
