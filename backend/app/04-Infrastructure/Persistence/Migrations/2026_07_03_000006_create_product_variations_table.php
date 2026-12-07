<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariationModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = ProductVariation::class;

    public function up(): void
    {
        Schema::create(ProductVariationModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('product_id');

            $table->frontpad('frontpad_id')->index();

            // External aggregator codes as an `{aggregator: code}` JSON map.
            $table->json('external_codes')->nullable();

            $table->cents('price');
            $table->weight();
            $table->quantity('quantity')->nullable();

            $table->sortOrder();
            $table->isActive();

            $table->timestamps();

            $table->foreign('product_id')
                ->references('id')
                ->on(ProductModel::table())
                ->cascadeOnDelete();

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ProductVariationModel::table());
    }
};
