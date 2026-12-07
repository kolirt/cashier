<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\ClientMessageModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(ClientMessageModel::table(), function (Blueprint $table) {
            $table->timestamp('consumed_at')->nullable()->after('otp_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table(ClientMessageModel::table(), function (Blueprint $table) {
            $table->dropColumn('consumed_at');
        });
    }
};
