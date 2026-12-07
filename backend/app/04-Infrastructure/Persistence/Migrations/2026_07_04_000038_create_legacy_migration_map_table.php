<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookkeeping table for the one-off legacy data migration commands
 * (`legacy:migrate-*`). It maps a stable source key
 * (connection + entity type + legacy primary key) to the ULID of the entity
 * created in the new schema. This is what makes the migration commands
 * idempotent: a second run finds the existing mapping and skips the row
 * instead of creating a duplicate. It never touches the domain entities
 * themselves, so no domain table gains a `legacy_id` column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legacy_migration_map', function (Blueprint $table): void {
            $table->id();
            $table->string('connection');
            $table->string('entity_type');
            $table->string('legacy_id');
            $table->char('new_id', 26);
            $table->timestamps();

            $table->unique(['connection', 'entity_type', 'legacy_id'], 'legacy_migration_map_source_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_migration_map');
    }
};
