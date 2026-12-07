<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Core\Http\Controllers;

use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class FileController
{
    public function show(string $uuid, string $extension): StreamedResponse
    {
        $file = FileModel::query()->find($uuid);

        if (is_null($file)) {
            abort(404);
        }

        return $file->responseFile('src', $uuid.'.'.$file->extension);
    }
}
