<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Infrastructure\Persistence\Eloquent\Models\KitchenModel;
use App\Infrastructure\Persistence\Eloquent\Models\ZoneModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Zone::class;

    public function up(): void
    {
        Schema::create(ZoneModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('kitchen_id');

            // Internal (back-office) name — not client-facing.
            $table->string('name');

            // GPS polygons: [[{lat, lng}, ...], ...]. The only source of truth
            // for delivery-zone geometry — never hardcoded in code.
            $table->json('paths');

            $table->cents('delivery_price')->default(0);
            $table->cents('min_order_amount')->default(0);
            $table->cents('free_delivery_from')->nullable();

            $table->isActive();

            $table->timestamps();

            $table->foreign('kitchen_id')
                ->references('id')
                ->on(KitchenModel::table())
                ->cascadeOnDelete();

            $table->index('kitchen_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ZoneModel::table());
    }
};
