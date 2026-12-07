<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Option\Option;
use App\Infrastructure\Persistence\Eloquent\Models\OptionModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Option::class;

    public function up(): void
    {
        Schema::create(OptionModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            // Client-facing name as a `{locale: value}` JSON map.
            $table->json('name');

            $table->sortOrder();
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
        Schema::dropIfExists(OptionModel::table());
    }
};
