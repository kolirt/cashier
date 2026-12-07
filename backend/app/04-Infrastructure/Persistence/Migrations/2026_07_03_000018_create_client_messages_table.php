<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\ClientMessageModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(ClientMessageModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('client_id');

            $table->binaryUlid('region_id')->nullable();

            $table->text('message');

            $table->boolean('is_otp')->default(false);
            $table->string('otp_code')->nullable();
            $table->timestamp('otp_expires_at')->nullable();

            $table->timestamp('sms_sent_at')->nullable();
            $table->timestamp('email_sent_at')->nullable();

            $table->timestamps();

            $table->foreign('client_id')
                ->references('id')
                ->on(ClientModel::table())
                ->cascadeOnDelete();

            $table->index('client_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ClientMessageModel::table());
    }
};
