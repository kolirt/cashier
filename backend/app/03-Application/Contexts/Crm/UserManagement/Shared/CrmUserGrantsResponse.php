<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\Shared;

use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Shared\DTOs\DtoResponse;

/**
 * Grants grouped for the UI matrix: per (section, action) an `all` entry, a
 * `shops` entry with a list of shop ids, and/or a `regions` entry with region
 * ids.
 */
final readonly class CrmUserGrantsResponse extends DtoResponse
{
    /**
     * @param  list<array<string, mixed>>  $grants
     */
    public function __construct(
        public array $grants,
    ) {}

    /**
     * @param  array<Grant>  $grants
     */
    public static function fromGrants(array $grants): self
    {
        $groups = [];

        foreach ($grants as $grant) {
            $key = $grant->section->getValue().'.'.$grant->action->getValue();

            $groups[$key] ??= [
                'section' => $grant->section->getValue(),
                'action' => $grant->action->getValue(),
                'all' => false,
                'shops' => [],
                'regions' => [],
            ];

            match ($grant->scopeType) {
                ScopeType::All => $groups[$key]['all'] = true,
                ScopeType::Shop => $groups[$key]['shops'][] = $grant->scopeId->getValueAsString(),
                ScopeType::Region => $groups[$key]['regions'][] = $grant->scopeId->getValueAsString(),
            };
        }

        $entries = [];

        foreach ($groups as $group) {
            if ($group['all']) {
                $entries[] = [
                    'section' => $group['section'],
                    'action' => $group['action'],
                    'scope' => 'all',
                ];
            }

            if ($group['shops'] !== []) {
                $entries[] = [
                    'section' => $group['section'],
                    'action' => $group['action'],
                    'scope' => 'shops',
                    'ids' => $group['shops'],
                ];
            }

            if ($group['regions'] !== []) {
                $entries[] = [
                    'section' => $group['section'],
                    'action' => $group['action'],
                    'scope' => 'regions',
                    'ids' => $group['regions'],
                ];
            }
        }

        return new self($entries);
    }

    public function toArray(): array
    {
        return [
            'grants' => $this->grants,
        ];
    }
}
