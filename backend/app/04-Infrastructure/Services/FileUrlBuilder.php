<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Infrastructure\Persistence\Eloquent\Models\FileModel;

/**
 * Builds public URLs for stored files, including Cloudflare Image
 * Resizing variants (`/cdn-cgi/image/{options}/...`) — port of the
 * medis cdn_url builder.
 */
final readonly class FileUrlBuilder
{
    private const CDN_IMAGE_PREFIX = '/cdn-cgi/image/';

    public function url(FileModel $file): string
    {
        return route('file', [
            'uuid' => $file->uuid,
            'extension' => $file->extension,
        ]);
    }

    /**
     * Template with a literal `{options}` placeholder for the frontend
     * to substitute (mirrors the medis `cdn_url` resource field).
     */
    public function cdnUrlTemplate(FileModel $file): string
    {
        return config('app.url').self::CDN_IMAGE_PREFIX.'{options}'.$this->relativeUrl($file);
    }

    /**
     * Concrete Cloudflare variant URL, e.g. `cdnUrl($file, ['width' => 100, 'format' => 'auto'])`
     * → `https://host/cdn-cgi/image/width=100,format=auto/file/{uuid}.{ext}`.
     *
     * @param  array<string, string|int>  $options
     */
    public function cdnUrl(FileModel $file, array $options): string
    {
        $formatted = collect($options)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode(',');

        return config('app.url').self::CDN_IMAGE_PREFIX.$formatted.$this->relativeUrl($file);
    }

    private function relativeUrl(FileModel $file): string
    {
        return route('file', [
            'uuid' => $file->uuid,
            'extension' => $file->extension,
        ], false);
    }
}
