<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\PromocodeModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Promocode::class;

    public function up(): void
    {
        Schema::create(PromocodeModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            $table->string('code', 64);
            $table->string('type');

            $table->unsignedInteger('percent')->nullable();
            $table->cents('amount')->nullable();

            $table->boolean('can_used_with_promotions')->default(false);
            $table->boolean('is_used_once')->default(false);
            $table->boolean('is_personal')->default(false);
            $table->boolean('first_order_only')->default(false);

            $table->cents('min_order_amount')->nullable();
            $table->cents('max_discount')->nullable();

            $table->unsignedInteger('used')->default(0);
            $table->unsignedInteger('usage_limit')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('expired_at')->nullable();

            $table->isActive();

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on(RegionModel::table())
                ->cascadeOnDelete();

            $table->index('region_id');
            $table->index('code');

            $table->unique(['region_id', 'code']);
        });

        Schema::create('promocode_product', function (Blueprint $table) {
            $table->foreignBinaryUlid('promocode_id');
            $table->foreignBinaryUlid('product_id');

            $table->foreign('promocode_id')
                ->references('id')
                ->on(PromocodeModel::table())
                ->cascadeOnDelete();

            $table->foreign('product_id')
                ->references('id')
                ->on(ProductModel::table())
                ->cascadeOnDelete();

            $table->primary(['promocode_id', 'product_id']);
        });

        Schema::create('promocode_category', function (Blueprint $table) {
            $table->foreignBinaryUlid('promocode_id');
            $table->foreignBinaryUlid('category_id');

            $table->foreign('promocode_id')
                ->references('id')
                ->on(PromocodeModel::table())
                ->cascadeOnDelete();

            $table->foreign('category_id')
                ->references('id')
                ->on(CategoryModel::table())
                ->cascadeOnDelete();

            $table->primary(['promocode_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promocode_category');
        Schema::dropIfExists('promocode_product');
        Schema::dropIfExists(PromocodeModel::table());
    }
};
