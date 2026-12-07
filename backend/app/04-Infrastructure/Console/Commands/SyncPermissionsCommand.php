<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use App\Domain\UserManagement\Permissions\PermissionRegistry;
use App\Shared\ValueObjects\Ulid;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class SyncPermissionsCommand extends Command
{
    protected $signature = 'crm:sync-permissions';

    protected $description = 'Sync the in-code permission registry into the crm_permissions table';

    public function handle(): int
    {
        $now = new DateTimeImmutable;

        $registry = PermissionRegistry::all();
        $registryKeys = array_map(fn ($permission) => $permission->key(), $registry);

        $existing = DB::table('crm_permissions')->get();
        $existingKeys = $existing
            ->map(fn ($row) => $row->section.'.'.$row->action)
            ->all();

        $created = 0;

        foreach ($registry as $permission) {
            if (in_array($permission->key(), $existingKeys, true)) {
                continue;
            }

            DB::table('crm_permissions')->insert([
                'id' => Ulid::generate()->getValueAsBinary(),
                'section' => $permission->section->getValue(),
                'action' => $permission->action->getValue(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $created++;
        }

        $removed = 0;

        foreach ($existing as $row) {
            if (in_array($row->section.'.'.$row->action, $registryKeys, true)) {
                continue;
            }

            DB::table('crm_permissions')->where('id', $row->id)->delete();
            $removed++;
        }

        $this->info(sprintf(
            'Permissions synced. total=%d created=%d removed=%d',
            count($registry),
            $created,
            $removed,
        ));

        return self::SUCCESS;
    }
}
