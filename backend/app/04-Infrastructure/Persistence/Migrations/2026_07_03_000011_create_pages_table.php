<?php

declare(strict_types=1);

use App\Domain\Content\Entities\Page\Page;
use App\Infrastructure\Persistence\Eloquent\Models\PageAdditionModel;
use App\Infrastructure\Persistence\Eloquent\Models\PageModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Page::class;

    public function up(): void
    {
        Schema::create(PageModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('shop_id');

            $table->string('type');
            $table->string('key', 64);

            // Client-facing title as a `{locale: value}` JSON map.
            $table->json('title');

            $table->timestamps();

            $table->foreign('shop_id')
                ->references('id')
                ->on(ShopModel::table())
                ->cascadeOnDelete();

            $table->index('shop_id');
            $table->unique(['shop_id', 'key']);
        });

        Schema::create(PageAdditionModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('page_id');

            $table->string('key', 64);
            $table->string('title');
            $table->string('description')->nullable();
            $table->string('array_item_title')->nullable();

            // Field schema + current data for the single-object slot.
            $table->json('object_structure')->nullable();
            $table->json('object_data')->nullable();

            // Field schema + current data for the repeatable-items slot.
            $table->json('array_structure')->nullable();
            $table->json('array_data')->nullable();

            $table->sortOrder();

            $table->timestamps();

            $table->foreign('page_id')
                ->references('id')
                ->on(PageModel::table())
                ->cascadeOnDelete();

            $table->index('page_id');
            $table->unique(['page_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(PageAdditionModel::table());
        Schema::dropIfExists(PageModel::table());
    }
};
