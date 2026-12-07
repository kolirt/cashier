<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientReceiverModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(ClientReceiverModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('client_id');

            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('father_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            $table->boolean('is_default')->default(false);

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
        Schema::dropIfExists(ClientReceiverModel::table());
    }
};
