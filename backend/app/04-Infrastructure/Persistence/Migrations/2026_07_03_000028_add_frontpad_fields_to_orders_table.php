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
            // Frontpad order identifiers returned by the `new_order` call.
            $table->string('frontpad_id')->nullable()->after('payment_response');
            $table->string('frontpad_number')->nullable()->after('frontpad_id');

            // Snapshot of the payload actually sent to Frontpad.
            $table->json('frontpad_data')->nullable()->after('frontpad_number');

            // Send semaphore — guards against concurrent / duplicate sends.
            $table->boolean('frontpad_sending')->default(false)->after('frontpad_data');
            $table->timestamp('frontpad_sending_at')->nullable()->after('frontpad_sending');

            // Last status code received from the Frontpad status callback.
            $table->string('last_frontpad_code')->nullable()->after('frontpad_sending_at');

            $table->index('frontpad_id');
        });
    }

    public function down(): void
    {
        Schema::table(OrderModel::table(), function (Blueprint $table) {
            $table->dropIndex(['frontpad_id']);
            $table->dropColumn([
                'frontpad_id',
                'frontpad_number',
                'frontpad_data',
                'frontpad_sending',
                'frontpad_sending_at',
                'last_frontpad_code',
            ]);
        });
    }
};
