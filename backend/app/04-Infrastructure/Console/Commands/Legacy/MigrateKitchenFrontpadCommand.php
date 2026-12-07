<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands\Legacy;

use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Kitchen\Contexts\KitchenCrmContext;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\FrontpadId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies the Frontpad affiliate/point identifiers from a legacy `kitchens` row
 * (e.g. `legacy_cashier.kitchens.frontpad_affiliate_id` /
 * `frontpad_point_id`) onto ONE target kitchen in the new system.
 *
 * This is a thin bridge command: the old master systems have no standalone
 * cashiers / conditions / glovo-store / stores tables locally, so Frontpad
 * requisites are the only reliably-present source. When several legacy kitchens
 * exist, pass `--legacy-kitchen-id=` to pick one; otherwise the first row is
 * used. Idempotent — re-running with the same values changes nothing.
 * `--dry-run` writes nothing.
 */
final class MigrateKitchenFrontpadCommand extends LegacyMigrationCommand
{
    protected $signature = 'legacy:migrate-kitchen-frontpad {connection} {kitchen_id} {--legacy-kitchen-id=} {--dry-run}';

    protected $description = 'Copy Frontpad affiliate/point ids from a legacy kitchens row into a target kitchen';

    public function handle(
        KitchenRepositoryInterface $kitchens,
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

        if (!Schema::connection($connection)->hasTable('kitchens')) {
            $this->error(sprintf('Connection "%s" has no "kitchens" table.', $connection));

            return self::FAILURE;
        }

        $query = DB::connection($connection)->table('kitchens')->orderBy('id');

        $legacyKitchenId = $this->option('legacy-kitchen-id');

        if (!is_null($legacyKitchenId)) {
            $query->where('id', $legacyKitchenId);
        }

        $legacy = $query->first();

        if (is_null($legacy)) {
            $this->error('No matching legacy kitchen row was found.');

            return self::FAILURE;
        }

        $affiliate = $this->frontpadId($legacy->frontpad_affiliate_id ?? null);
        $point = $this->frontpadId($legacy->frontpad_point_id ?? null);

        if ($this->isDryRun()) {
            $this->warn('DRY RUN — no changes will be written.');
        } else {
            $transaction->execute(function () use ($kitchens, $kitchen, $affiliate, $point): void {
                (new KitchenCrmContext($kitchen))->setFrontpad($affiliate, $point);
                $kitchens->save($kitchen);
            });
        }

        $this->info(sprintf(
            'Frontpad requisites copied from "%s" kitchen #%s into kitchen %s.%s affiliate=%s point=%s',
            $connection,
            $legacy->id,
            $kitchen->getId()->getValueAsString(),
            $this->isDryRun() ? ' [dry-run]' : '',
            is_null($affiliate) ? 'null' : (string) $affiliate->getValue(),
            is_null($point) ? 'null' : (string) $point->getValue(),
        ));

        return self::SUCCESS;
    }

    private function frontpadId(mixed $raw): ?FrontpadId
    {
        if (is_null($raw) || $raw === '' || !is_numeric($raw)) {
            return null;
        }

        return FrontpadId::fromInt((int) $raw);
    }
}
