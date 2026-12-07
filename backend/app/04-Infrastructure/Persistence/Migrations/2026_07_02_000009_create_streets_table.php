<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Street\Street;
use App\Infrastructure\Persistence\Eloquent\Models\CityModel;
use App\Infrastructure\Persistence\Eloquent\Models\StreetModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Street::class;

    public function up(): void
    {
        Schema::create(StreetModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('city_id');

            // Client-facing localized name: JSON locale => value map.
            $table->json('name');

            $table->isActive();

            $table->timestamps();

            $table->foreign('city_id')
                ->references('id')
                ->on(CityModel::table())
                ->cascadeOnDelete();

            $table->index('city_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(StreetModel::table());
    }
};
