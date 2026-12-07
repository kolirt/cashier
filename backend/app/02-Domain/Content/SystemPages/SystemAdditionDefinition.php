<?php

declare(strict_types=1);

namespace App\Domain\Content\SystemPages;

use App\Domain\Content\ValueObjects\PageAdditionStructure;

/**
 * The in-code definition of one system-page block: schema plus default data.
 */
final readonly class SystemAdditionDefinition
{
    /**
     * @param  array<string, mixed>|null  $objectData
     * @param  list<array<string, mixed>>|null  $arrayData
     */
    public function __construct(
        public string $key,
        public string $title,
        public ?string $description,
        public ?PageAdditionStructure $objectStructure = null,
        public ?array $objectData = null,
        public ?string $arrayItemTitle = null,
        public ?PageAdditionStructure $arrayStructure = null,
        public ?array $arrayData = null,
        public int $sortOrder = 0,
    ) {}
}
