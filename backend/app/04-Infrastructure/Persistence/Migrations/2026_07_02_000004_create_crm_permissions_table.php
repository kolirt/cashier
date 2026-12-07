<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Canonical registry of permissions (section + action). The list is
     * defined in code (PermissionRegistry) and mirrored here by the
     * `crm:sync-permissions` command.
     */
    public function up(): void
    {
        Schema::create('crm_permissions', function (Blueprint $table) {
            $table->binaryUlid('id')->primary();
            $table->string('section', 50);
            $table->string('action', 20);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique(['section', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_permissions');
    }
};
