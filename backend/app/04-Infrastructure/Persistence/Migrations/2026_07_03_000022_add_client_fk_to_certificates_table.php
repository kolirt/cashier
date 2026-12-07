<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\CertificateModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite (test DB) cannot add a foreign key to an existing table; the
        // column already exists from migration 000014, so the constraint is a
        // production-only refinement.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table(CertificateModel::table(), function (Blueprint $table) {
            // The clients table now exists — bind the personal-certificate
            // reference with a nullable FK that clears on client deletion.
            /** @var Blueprint $table */
            $table->foreign('client_id')
                ->references('id')
                ->on(ClientModel::table())
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table(CertificateModel::table(), function (Blueprint $table) {
            $table->dropForeign(['client_id']);
        });
    }
};
