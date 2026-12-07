<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per cell of the access matrix: user × permission × scope.
     * `scope_type` is all|shop|region; `scope_id` is null for `all`, otherwise
     * the shop or region ULID.
     */
    public function up(): void
    {
        Schema::create('crm_user_grants', function (Blueprint $table) {
            $table->binaryUlid('id')->primary();
            $table->foreignBinaryUlid('user_id');
            $table->string('section', 50);
            $table->string('action', 20);
            $table->string('scope_type', 10);

            // Scope target points at a shop or region. Those tables land in
            // stage 5, so the id is stored as a raw binary ULID WITHOUT a
            // foreign-key constraint on purpose.
            $table->binaryUlid('scope_id')->nullable();

            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'section', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_user_grants');
    }
};
