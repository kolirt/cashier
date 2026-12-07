<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use Illuminate\Http\UploadedFile;

/**
 * Creates polymorphic file records (port of the medis FileService).
 * The actual file is written to the disk by master-model when the
 * `src` UploadedFile attribute is persisted on save().
 */
final readonly class FileService
{
    public function store(
        UploadedFile $file,
        mixed $fileableId,
        string $fileableType,
        ?string $index = null,
        bool $deleteExisting = true,
    ): FileModel {
        if ($deleteExisting) {
            FileModel::query()
                ->where('fileable_id', $fileableId)
                ->where('fileable_type', $fileableType)
                ->where('index', $index)
                ->get()
                ->each
                ->delete();
        }

        return FileModel::create([
            'src' => $file,
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'extension' => $file->extension(),
            'fileable_id' => $fileableId,
            'fileable_type' => $fileableType,
            'index' => $index,
        ]);
    }
}
