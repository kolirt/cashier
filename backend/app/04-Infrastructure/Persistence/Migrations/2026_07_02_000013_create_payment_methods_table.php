<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentMethodModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = PaymentMethod::class;

    public function up(): void
    {
        Schema::create(PaymentMethodModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            // Client-facing localized name: JSON locale => value map.
            $table->json('name');

            $table->string('type', 20);

            // WayForPay merchant credentials, stored as encrypted ciphertext
            // via the model's `encrypted:array` cast. Nullable: only the
            // `wayforpay` type carries a config.
            $table->text('wayforpay_config')->nullable();

            // Fiscalization payment label for Checkbox (e.g. CASH / CASHLESS).
            $table->string('checkbox_payment_type');

            $table->isActive();
            $table->sortOrder();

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
        Schema::dropIfExists(PaymentMethodModel::table());
    }
};
