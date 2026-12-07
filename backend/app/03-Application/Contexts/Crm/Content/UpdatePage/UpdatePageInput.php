<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\UpdatePage;

final readonly class UpdatePageInput
{
    /**
     * Each addition entry is `{id: string, object_data?: array|null, array_data?: list<array>|null}`.
     * `object_data`/`array_data` are OPTIONAL per addition: an absent key
     * leaves the block's current data untouched; a present key (even `null`)
     * replaces it.
     *
     * @param  array<string, string>|null  $title  Locale => value map.
     * @param  list<array<string, mixed>>  $additions
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public ?array $title,
        public array $additions,
    ) {}
}
