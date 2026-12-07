<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\CashRegisterModel;
use App\Infrastructure\Persistence\Eloquent\Models\FiscalConditionModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(FiscalConditionModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('shop_id');
            $table->string('payment_type');
            $table->string('frontpad_status');
            $table->boolean('only_if_need_client')->default(false);
            $table->foreignBinaryUlid('cash_register_id');

            $table->timestamps();

            $table->foreign('shop_id')
                ->references('id')
                ->on(ShopModel::table())
                ->cascadeOnDelete();

            $table->foreign('cash_register_id')
                ->references('id')
                ->on(CashRegisterModel::table())
                ->cascadeOnDelete();

            $table->index('cash_register_id');

            $table->unique(['shop_id', 'payment_type', 'frontpad_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(FiscalConditionModel::table());
    }
};
