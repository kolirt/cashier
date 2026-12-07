<?php

declare(strict_types=1);

use App\Domain\Ordering\Entities\Order\Order;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentMethodModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Order::class;

    public function up(): void
    {
        Schema::create(OrderModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('shop_id');
            $table->foreignBinaryUlid('region_id');
            $table->binaryUlid('zone_id')->nullable();
            $table->binaryUlid('kitchen_id')->nullable();
            $table->binaryUlid('client_id')->nullable();

            // Customer snapshot.
            $table->string('customer_phone');
            $table->string('customer_first_name')->nullable();
            $table->string('customer_email')->nullable();

            // Delivery point.
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();

            // Address snapshot.
            $table->binaryUlid('city_id')->nullable();
            $table->string('street')->nullable();
            $table->string('house')->nullable();
            $table->string('flat')->nullable();
            $table->string('porch')->nullable();
            $table->string('code')->nullable();
            $table->string('floor')->nullable();
            $table->text('comment')->nullable();

            // Delivery timing.
            $table->string('delivery_type', 20)->default('now');
            $table->date('delivery_date')->nullable();
            $table->string('delivery_time', 10)->nullable();

            // Payment method snapshot.
            $table->foreignBinaryUlid('payment_method_id');
            $table->string('payment_code', 30);
            $table->string('payment_name');

            $table->string('status', 20)->default('new');
            $table->string('payment_status', 20)->default('processing');
            $table->json('payment_response')->nullable();

            // Money breakdown, in cents.
            $table->cents('subtotal');
            $table->cents('discount')->default(0);
            $table->cents('delivery_price')->default(0);
            $table->cents('certificate_amount')->default(0);
            $table->cents('bonus_amount')->default(0);
            $table->cents('total');

            $table->boolean('need_receipt')->default(false);
            $table->boolean('auto_confirm')->default(false);
            $table->unsignedInteger('person_count')->default(1);

            $table->timestamps();

            $table->foreign('shop_id')->references('id')->on(ShopModel::table())->cascadeOnDelete();
            $table->foreign('region_id')->references('id')->on(RegionModel::table())->cascadeOnDelete();
            $table->foreign('payment_method_id')->references('id')->on(PaymentMethodModel::table());
            $table->foreign('client_id')->references('id')->on(ClientModel::table())->nullOnDelete();

            $table->index('shop_id');
            $table->index('region_id');
            $table->index('client_id');
            $table->index('status');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(OrderModel::table());
    }
};
