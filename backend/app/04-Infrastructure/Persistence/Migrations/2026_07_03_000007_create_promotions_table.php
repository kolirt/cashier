<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\PromotionModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Promotion::class;

    public function up(): void
    {
        Schema::create(PromotionModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            // Client-facing name as a `{locale: value}` JSON map.
            $table->json('name');

            $table->unsignedInteger('nth');
            $table->unsignedInteger('percent');

            // Weekly happy-hours schedule as a `{weekday: [{from, to}]}` JSON map.
            $table->json('schedule')->nullable();

            $table->string('group_key')->nullable();

            $table->isActive();

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on(RegionModel::table())
                ->cascadeOnDelete();

            $table->index('region_id');
            $table->index('group_key');
        });

        Schema::create('promotion_category', function (Blueprint $table) {
            $table->foreignBinaryUlid('promotion_id');
            $table->foreignBinaryUlid('category_id');

            $table->foreign('promotion_id')
                ->references('id')
                ->on(PromotionModel::table())
                ->cascadeOnDelete();

            $table->foreign('category_id')
                ->references('id')
                ->on(CategoryModel::table())
                ->cascadeOnDelete();

            $table->primary(['promotion_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_category');
        Schema::dropIfExists(PromotionModel::table());
    }
};
