<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Discount\Discount;
use App\Infrastructure\Persistence\Eloquent\Models\DiscountModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariationModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Discount::class;

    public function up(): void
    {
        Schema::create(DiscountModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');
            $table->foreignBinaryUlid('product_variation_id');

            $table->cents('price');

            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();

            $table->quantity('quantity')->nullable();

            $table->isActive();

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on(RegionModel::table())
                ->cascadeOnDelete();

            $table->foreign('product_variation_id')
                ->references('id')
                ->on(ProductVariationModel::table())
                ->cascadeOnDelete();

            $table->index('region_id');
            $table->index('product_variation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(DiscountModel::table());
    }
};
