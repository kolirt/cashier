<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\ZoneModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(ZoneModel::table(), function (Blueprint $table) {
            // Colour of the zone polygons on the map (#RRGGBB), nullable.
            $table->string('color', 7)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table(ZoneModel::table(), function (Blueprint $table) {
            $table->dropColumn('color');
        });
    }
};
