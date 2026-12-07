<?php

declare(strict_types=1);

use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\AggregatorIncomingOrder;
use App\Infrastructure\Persistence\Eloquent\Models\AggregatorIncomingOrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = AggregatorIncomingOrder::class;

    public function up(): void
    {
        Schema::create(AggregatorIncomingOrderModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->string('aggregator', 20);
            $table->foreignBinaryUlid('shop_id');
            $table->string('external_code');

            $table->json('payload');

            // The internal order created from this webhook (null until processed).
            $table->binaryUlid('order_id')->nullable();

            $table->string('status', 20)->default('received');
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            $table->foreign('shop_id')->references('id')->on(ShopModel::table())->cascadeOnDelete();
            $table->foreign('order_id')->references('id')->on(OrderModel::table())->nullOnDelete();

            // Idempotency: a re-delivered webhook never spawns a second order.
            $table->unique(['aggregator', 'external_code'], 'agg_incoming_unique');
            $table->index('shop_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(AggregatorIncomingOrderModel::table());
    }
};
