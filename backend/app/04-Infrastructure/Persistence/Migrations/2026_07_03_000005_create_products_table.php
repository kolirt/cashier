<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Product\Product;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\IngredientModel;
use App\Infrastructure\Persistence\Eloquent\Models\OptionModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Infrastructure\Persistence\Eloquent\Models\TagModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Product::class;

    public function up(): void
    {
        Schema::create(ProductModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');
            $table->foreignBinaryUlid('category_id')->nullable();

            // Client-facing name and description as `{locale: value}` JSON maps.
            $table->json('name');
            $table->json('description')->nullable();

            $table->sortOrder();
            $table->isActive();

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on(RegionModel::table())
                ->cascadeOnDelete();

            $table->foreign('category_id')
                ->references('id')
                ->on(CategoryModel::table())
                ->nullOnDelete();

            $table->index('region_id');
            $table->index('category_id');
        });

        Schema::create('product_tag', function (Blueprint $table) {
            $table->foreignBinaryUlid('product_id');
            $table->foreignBinaryUlid('tag_id');

            $table->foreign('product_id')
                ->references('id')
                ->on(ProductModel::table())
                ->cascadeOnDelete();

            $table->foreign('tag_id')
                ->references('id')
                ->on(TagModel::table())
                ->cascadeOnDelete();

            $table->primary(['product_id', 'tag_id']);
        });

        Schema::create('product_ingredient', function (Blueprint $table) {
            $table->foreignBinaryUlid('product_id');
            $table->foreignBinaryUlid('ingredient_id');

            $table->foreign('product_id')
                ->references('id')
                ->on(ProductModel::table())
                ->cascadeOnDelete();

            $table->foreign('ingredient_id')
                ->references('id')
                ->on(IngredientModel::table())
                ->cascadeOnDelete();

            $table->primary(['product_id', 'ingredient_id']);
        });

        Schema::create('product_option', function (Blueprint $table) {
            $table->foreignBinaryUlid('product_id');
            $table->foreignBinaryUlid('option_id');

            $table->foreign('product_id')
                ->references('id')
                ->on(ProductModel::table())
                ->cascadeOnDelete();

            $table->foreign('option_id')
                ->references('id')
                ->on(OptionModel::table())
                ->cascadeOnDelete();

            $table->primary(['product_id', 'option_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_option');
        Schema::dropIfExists('product_ingredient');
        Schema::dropIfExists('product_tag');
        Schema::dropIfExists(ProductModel::table());
    }
};
