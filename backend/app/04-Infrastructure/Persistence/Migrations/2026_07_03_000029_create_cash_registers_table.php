<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\CashRegisterModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(CashRegisterModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->string('name');

            // Encrypted Checkbox credentials: login / password / license_key.
            $table->text('checkbox_config')->nullable();

            $table->boolean('is_production')->default(false);
            $table->boolean('enable_cash')->default(false);
            $table->boolean('enable_email_notification')->default(true);
            $table->boolean('enable_sms_notification')->default(true);

            // Encrypted Privat24 credentials: token / proxy.
            $table->text('privat24_config')->nullable();

            // Informational default shop only — a register is global and signs
            // receipts for many shops, so no cascade.
            $table->foreignBinaryUlid('shop_id')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('shop_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(CashRegisterModel::table());
    }
};
