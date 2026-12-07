<?php

declare(strict_types=1);

use App\Domain\Loyalty\Entities\BalanceType\BalanceType;
use App\Infrastructure\Persistence\Eloquent\Models\BalanceTypeModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = BalanceType::class;

    public function up(): void
    {
        Schema::create(BalanceTypeModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            // Client-facing program name as a `{locale: value}` JSON map.
            $table->json('name');

            $table->string('code', 64);

            // Whole-percent accrual rate, matching the Promotion percent format.
            $table->unsignedInteger('order_reward_percent')->default(0);

            $table->smallInteger('withdraw_rate')->default(1);

            $table->boolean('is_active')->default(false);

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on(RegionModel::table())
                ->cascadeOnDelete();

            $table->index('region_id');

            $table->unique(['region_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(BalanceTypeModel::table());
    }
};
