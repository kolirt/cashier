<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\CashRegisterModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderReceiptModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(OrderReceiptModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('order_id');
            $table->foreignBinaryUlid('cash_register_id');
            $table->foreignBinaryUlid('shop_id');

            $table->string('type')->default('sell');
            $table->string('payment_type');

            $table->cents('discount')->default(0);
            $table->cents('total')->default(0);

            $table->string('receipt_uid')->nullable();
            $table->timestamp('receipt_created_at')->nullable();

            // Send semaphore.
            $table->boolean('sending')->default(false);
            $table->timestamp('sending_at')->nullable();

            $table->boolean('canceled')->default(false);
            $table->boolean('need_receipt')->default(false);

            $table->timestamp('receipt_sent_via_email_at')->nullable();
            $table->timestamp('receipt_sent_via_sms_at')->nullable();
            $table->string('sms_uuid')->nullable();

            $table->timestamps();

            $table->foreign('order_id')
                ->references('id')
                ->on(OrderModel::table())
                ->cascadeOnDelete();

            $table->foreign('cash_register_id')
                ->references('id')
                ->on(CashRegisterModel::table())
                ->cascadeOnDelete();

            $table->foreign('shop_id')
                ->references('id')
                ->on(ShopModel::table())
                ->cascadeOnDelete();

            $table->index('order_id');
            $table->index('cash_register_id');
            $table->index('receipt_uid');
            $table->index(['sending', 'canceled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(OrderReceiptModel::table());
    }
};
