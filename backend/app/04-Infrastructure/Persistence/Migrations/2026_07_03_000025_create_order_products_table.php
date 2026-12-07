<?php

declare(strict_types=1);

use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderProductModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = OrderProduct::class;

    public function up(): void
    {
        Schema::create(OrderProductModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('order_id');

            $table->binaryUlid('product_variation_id');
            $table->binaryUlid('product_id')->nullable();

            // Snapshot of the purchased variation.
            $table->string('name');
            $table->cents('unit_price');
            $table->unsignedInteger('quantity');
            $table->cents('total');

            // Traced discount attribution for this line.
            $table->cents('discount_amount')->default(0);
            $table->string('discount_source', 20)->default('none');
            $table->string('discount_source_id')->nullable();

            $table->timestamps();

            $table->foreign('order_id')
                ->references('id')
                ->on(OrderModel::table())
                ->cascadeOnDelete();

            $table->index('order_id');
            $table->index('product_variation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(OrderProductModel::table());
    }
};
