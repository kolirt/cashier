<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\UploadPageFile;

use Illuminate\Http\UploadedFile;

final readonly class UploadPageFileInput
{
    public function __construct(
        public string $actingUserId,
        public string $pageId,
        public string $additionId,
        public UploadedFile $file,
    ) {}
}
