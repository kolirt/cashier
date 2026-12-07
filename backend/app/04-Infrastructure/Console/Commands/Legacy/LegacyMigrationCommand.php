<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands\Legacy;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Shared base for the one-off `legacy:migrate-*` commands.
 *
 * Provides the idempotency map plumbing: every migrated source row is recorded
 * in the `legacy_migration_map` table keyed by (connection, entity_type,
 * legacy_id) → new ULID. A repeated run finds the existing mapping and skips
 * the row. During a `--dry-run` nothing is written to the map or the domain
 * tables, but an in-memory overlay still resolves freshly-"created" parents
 * (e.g. a product can find the category it would have created moments earlier).
 */
abstract class LegacyMigrationCommand extends Command
{
    /**
     * In-memory overlay of "type:legacyId" => new ULID string, covering both
     * the current run (including dry-run) and already-persisted mappings.
     *
     * @var array<string, string>
     */
    private array $localMap = [];

    protected function isDryRun(): bool
    {
        return (bool) $this->option('dry-run');
    }

    /**
     * Ensure the given connection name is actually configured, failing loudly
     * so a typo never silently reads from the wrong database.
     */
    protected function assertConnectionConfigured(string $connection): bool
    {
        if (is_null(config("database.connections.$connection"))) {
            $this->error(sprintf('Database connection "%s" is not configured.', $connection));

            return false;
        }

        return true;
    }

    /**
     * Resolve the previously-migrated new ULID for a legacy source key, or null
     * when it has never been migrated. Checks the in-memory overlay first, then
     * the persistent map table.
     */
    protected function lookup(string $connection, string $type, int|string $legacyId): ?string
    {
        $key = $this->mapKey($type, $legacyId);

        if (isset($this->localMap[$key])) {
            return $this->localMap[$key];
        }

        $row = DB::table('legacy_migration_map')
            ->where('connection', $connection)
            ->where('entity_type', $type)
            ->where('legacy_id', (string) $legacyId)
            ->first();

        if (is_null($row)) {
            return null;
        }

        return $this->localMap[$key] = $row->new_id;
    }

    /**
     * Record a freshly migrated mapping. On a dry run only the in-memory overlay
     * is touched so downstream rows still resolve; nothing is persisted.
     */
    protected function remember(string $connection, string $type, int|string $legacyId, string $newId): void
    {
        $this->localMap[$this->mapKey($type, $legacyId)] = $newId;

        if ($this->isDryRun()) {
            return;
        }

        DB::table('legacy_migration_map')->insert([
            'connection' => $connection,
            'entity_type' => $type,
            'legacy_id' => (string) $legacyId,
            'new_id' => $newId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function mapKey(string $type, int|string $legacyId): string
    {
        return $type.':'.$legacyId;
    }
}
