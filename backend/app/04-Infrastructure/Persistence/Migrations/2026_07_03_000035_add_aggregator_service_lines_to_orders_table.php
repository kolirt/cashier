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
            // Synthetic Frontpad lines carried by aggregator (Glovo/Bolt) orders:
            // list of {code, name, price (cents), quantity}. Null for storefront
            // orders. Appended after catalogue lines by the Frontpad builder.
            $table->json('aggregator_service_lines')->nullable()->after('person_count');
        });
    }

    public function down(): void
    {
        Schema::table(OrderModel::table(), function (Blueprint $table) {
            $table->dropColumn('aggregator_service_lines');
        });
    }
};
