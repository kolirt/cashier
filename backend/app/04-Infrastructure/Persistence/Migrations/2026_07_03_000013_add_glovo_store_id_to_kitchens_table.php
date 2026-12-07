<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\KitchenModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(KitchenModel::table(), function (Blueprint $table) {
            // External Glovo store (point) id — the legacy glovo_stores.glovo_id.
            $table->string('glovo_store_id')->nullable()->index()->after('frontpad_point');
        });
    }

    public function down(): void
    {
        Schema::table(KitchenModel::table(), function (Blueprint $table) {
            $table->dropColumn('glovo_store_id');
        });
    }
};
