<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Infrastructure\Persistence\Eloquent\Models\KitchenModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Kitchen::class;

    public function up(): void
    {
        Schema::create(KitchenModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            // Internal back-office label, not client-facing.
            $table->string('name');

            $table->frontpad('frontpad_affiliate');
            $table->frontpad('frontpad_point');

            $table->string('address')->nullable();

            $table->coordinates();

            $table->isActive();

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
        Schema::dropIfExists(KitchenModel::table());
    }
};
