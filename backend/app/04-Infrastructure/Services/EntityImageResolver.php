<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use App\Shared\ValueObjects\Ulid;

/**
 * Resolves the public URL of the single image attached to a catalog entity
 * (Category, Product) through the polymorphic files table. Returns null when
 * the entity has no image.
 */
final readonly class EntityImageResolver
{
    public function __construct(
        private FileUrlBuilder $urls,
    ) {}

    public function url(string $entityId, string $fileableType, ?string $index = null): ?string
    {
        /** @var FileModel|null $file */
        $file = FileModel::query()
            ->where('fileable_id', Ulid::fromString($entityId)->getValueAsBinary())
            ->where('fileable_type', $fileableType)
            ->where('index', $index)
            ->latest()
            ->first();

        return is_null($file) ? null : $this->urls->url($file);
    }
}
