<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Core\Http\Controllers;

use Illuminate\Http\Request;

final class CsrfController
{
    public function csrf(Request $request)
    {
        return api()
            ->success()
            ->setData([
                'csrfToken' => $request->session()->token(),
            ])
            ->render();
    }
}
