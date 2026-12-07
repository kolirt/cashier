<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(OrderModel::table(), function (Blueprint $table) {
            // Operator manual discount trace (call-center orders). Null for
            // storefront/aggregator orders. `reason` and `author_id` are
            // mandatory whenever a manual discount is applied — the operator
            // must justify it and is recorded as its author.
            $table->string('manual_discount_type', 20)->nullable()->after('aggregator_service_lines');
            $table->unsignedInteger('manual_discount_percent')->nullable()->after('manual_discount_type');
            $table->unsignedInteger('manual_discount_amount')->nullable()->after('manual_discount_percent');
            $table->string('manual_discount_reason')->nullable()->after('manual_discount_amount');
            $table->binaryUlid('manual_discount_author_id')->nullable()->after('manual_discount_reason');
        });
    }

    public function down(): void
    {
        Schema::table(OrderModel::table(), function (Blueprint $table) {
            $table->dropColumn([
                'manual_discount_type',
                'manual_discount_percent',
                'manual_discount_amount',
                'manual_discount_reason',
                'manual_discount_author_id',
            ]);
        });
    }
};
