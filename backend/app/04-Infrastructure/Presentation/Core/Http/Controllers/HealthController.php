<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Core\Http\Controllers;

final class HealthController
{
    public function index()
    {
        return api()->render();
    }
}
