<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands\Legacy;

use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Zone\Contexts\ZoneCrmContext;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneColor;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Migrates legacy delivery geo-zones into new `Zone`s attached to ONE target
 * kitchen. Source polygons live in the DB (never in PHP):
 *   - `legacy_cashier.zones.paths`      (JSON)   + fill_color
 *   - `legacy_origami.kitchen_areas.paths` (longtext JSON) + min_price + fill_color
 *   - `legacy_sushishtat.kitchen_areas.paths`
 *
 * Legacy `paths` is a flat list of `{lat, lng}` points (a single polygon); it
 * is wrapped into the new `ZonePaths` shape `list<list<{lat,lng}>>`. A polygon
 * with fewer than 3 points or invalid coordinates is reported and skipped
 * rather than aborting the whole run.
 *
 * Idempotent via `legacy_migration_map`; `--dry-run` writes nothing.
 */
final class MigrateZonesCommand extends LegacyMigrationCommand
{
    protected $signature = 'legacy:migrate-zones {connection} {kitchen_id} {--dry-run}';

    protected $description = 'Migrate legacy delivery zones/kitchen_areas polygons into a target kitchen';

    public function handle(
        KitchenRepositoryInterface $kitchens,
        ZoneRepositoryInterface $zones,
        TransactionInterface $transaction,
    ): int {
        $connection = (string) $this->argument('connection');
        $kitchenIdRaw = (string) $this->argument('kitchen_id');

        if (!$this->assertConnectionConfigured($connection)) {
            return self::FAILURE;
        }

        $kitchen = $kitchens->find(KitchenId::fromString($kitchenIdRaw));

        if (is_null($kitchen)) {
            $this->error(sprintf('Kitchen "%s" was not found in the new system.', $kitchenIdRaw));

            return self::FAILURE;
        }

        $schema = Schema::connection($connection);
        $table = match (true) {
            $schema->hasTable('kitchen_areas') => 'kitchen_areas',
            $schema->hasTable('zones') => 'zones',
            default => null,
        };

        if (is_null($table)) {
            $this->error(sprintf('Connection "%s" has neither a "kitchen_areas" nor a "zones" table.', $connection));

            return self::FAILURE;
        }

        if ($this->isDryRun()) {
            $this->warn('DRY RUN — no changes will be written.');
        }

        $kitchenId = $kitchen->getId();
        $activeColumn = $schema->hasColumn($table, 'active') ? 'active' : 'is_active';
        $hasMinPrice = $schema->hasColumn($table, 'min_price');

        $created = 0;
        $skipped = 0;
        $invalid = 0;

        foreach (DB::connection($connection)->table($table)->orderBy('id')->cursor() as $row) {
            if (!is_null($this->lookup($connection, 'zone', $row->id))) {
                $skipped++;

                continue;
            }

            $paths = $this->parsePaths($row->paths);

            if (is_null($paths)) {
                $this->warn(sprintf('Zone #%s ("%s") has no valid polygon — skipped.', $row->id, $row->name));
                $invalid++;

                continue;
            }

            try {
                $zone = ZoneCrmContext::create(
                    kitchenId: $kitchenId,
                    name: ZoneName::fromString((string) $row->name),
                    color: $this->color($row->fill_color ?? null),
                    paths: $paths,
                    deliveryPrice: Cents::fromInt(0),
                    minOrderAmount: Cents::fromInt($hasMinPrice ? (int) round(((float) ($row->min_price ?? 0)) * 100) : 0),
                    freeDeliveryFrom: null,
                    isActive: IsActive::fromBool($row->{$activeColumn} ?? true),
                )->getZone();
            } catch (Throwable $e) {
                $this->warn(sprintf('Zone #%s ("%s") could not be built: %s — skipped.', $row->id, $row->name, $e->getMessage()));
                $invalid++;

                continue;
            }

            if (!$this->isDryRun()) {
                $transaction->execute(fn () => $zones->save($zone));
            }

            $this->remember($connection, 'zone', $row->id, $zone->getId()->getValueAsString());
            $created++;
        }

        $this->info(sprintf(
            'Zones migrated from "%s".%s kitchen=%s table=%s created=%d skipped=%d invalid=%d',
            $connection,
            $this->isDryRun() ? ' [dry-run]' : '',
            $kitchenId->getValueAsString(),
            $table,
            $created,
            $skipped,
            $invalid,
        ));

        return self::SUCCESS;
    }

    /**
     * Parse legacy `paths` (a flat JSON list of {lat,lng} points) into a
     * new-shape ZonePaths (a list with one polygon). Returns null on any
     * structural problem so the caller can skip the row.
     */
    private function parsePaths(mixed $raw): ?ZonePaths
    {
        if (is_null($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode((string) $raw, true);

        if (!is_array($decoded) || $decoded === []) {
            return null;
        }

        // Accept either a flat list of points or an already-nested polygon list.
        $polygons = isset($decoded[0]['lat']) ? [$decoded] : $decoded;

        try {
            $paths = ZonePaths::fromArray($polygons);
        } catch (Throwable) {
            return null;
        }

        return $paths->isEmpty() ? null : $paths;
    }

    private function color(mixed $raw): ?ZoneColor
    {
        if (is_string($raw) && preg_match('/^#[0-9a-f]{6}$/i', $raw)) {
            return ZoneColor::fromString($raw);
        }

        return null;
    }
}
