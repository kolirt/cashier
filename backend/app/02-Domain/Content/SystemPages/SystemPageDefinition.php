<?php

declare(strict_types=1);

namespace App\Domain\Content\SystemPages;

/**
 * The in-code definition of one system page every shop must have.
 */
final readonly class SystemPageDefinition
{
    /**
     * @param  array<string, string>  $title  Locale => value map.
     * @param  list<SystemAdditionDefinition>  $additions
     */
    public function __construct(
        public string $key,
        public array $title,
        public array $additions,
    ) {}
}
