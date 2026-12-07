<?php

declare(strict_types=1);

use App\Domain\Aggregators\Entities\AggregatorProductMapping\AggregatorProductMapping;
use App\Infrastructure\Persistence\Eloquent\Models\AggregatorProductMappingModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariationModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = AggregatorProductMapping::class;

    public function up(): void
    {
        Schema::create(AggregatorProductMappingModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->string('aggregator', 20);
            $table->foreignBinaryUlid('shop_id');
            $table->string('external_code');

            // Target: either an internal catalogue variation OR a direct
            // Frontpad code override (mutually exclusive, enforced in the domain).
            $table->binaryUlid('product_variation_id')->nullable();
            $table->string('frontpad_code', 50)->nullable();

            $table->timestamps();

            $table->foreign('shop_id')->references('id')->on(ShopModel::table())->cascadeOnDelete();
            $table->foreign('product_variation_id')
                ->references('id')->on(ProductVariationModel::table())->nullOnDelete();

            $table->unique(['aggregator', 'shop_id', 'external_code'], 'agg_mappings_unique');
            $table->index('shop_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(AggregatorProductMappingModel::table());
    }
};
