<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Region\Region;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Region::class;

    public function up(): void
    {
        Schema::create(RegionModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('shop_id');

            // Client-facing localized name: JSON locale => value map.
            $table->json('name');

            $table->isActive();
            $table->sortOrder();

            $table->timestamps();

            $table->foreign('shop_id')
                ->references('id')
                ->on(ShopModel::table())
                ->cascadeOnDelete();

            $table->index('shop_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(RegionModel::table());
    }
};
