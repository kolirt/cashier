<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\City\City;
use App\Infrastructure\Persistence\Eloquent\Models\CityModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = City::class;

    public function up(): void
    {
        Schema::create(CityModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            // Client-facing localized name: JSON locale => value map.
            $table->json('name');

            $table->isActive();
            $table->sortOrder();

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on(RegionModel::table())
                ->cascadeOnDelete();

            $table->index('region_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(CityModel::table());
    }
};
