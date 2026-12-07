<?php

declare(strict_types=1);

use App\Domain\Aggregators\Entities\ShopAggregatorSetting\ShopAggregatorSetting;
use App\Infrastructure\Persistence\Eloquent\Models\ShopAggregatorSettingModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = ShopAggregatorSetting::class;

    public function up(): void
    {
        Schema::create(ShopAggregatorSettingModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('shop_id');

            // Frontpad codes for the synthetic aggregator service positions.
            $table->string('delivery_code', 50)->nullable();
            $table->string('surcharge_code', 50)->nullable();
            $table->string('service_fee_code', 50)->nullable();
            $table->string('default_product_code', 50)->nullable();

            $table->timestamps();

            $table->foreign('shop_id')->references('id')->on(ShopModel::table())->cascadeOnDelete();

            $table->unique('shop_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ShopAggregatorSettingModel::table());
    }
};
