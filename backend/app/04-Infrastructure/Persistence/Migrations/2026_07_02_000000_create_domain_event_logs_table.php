<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_event_logs', function (Blueprint $table) {
            $table->binaryUlid('id')->primary();
            $table->string('event_name', 100);
            $table->string('subject_type', 50);
            $table->binaryUlid('subject_id');
            $table->json('previous_snapshot')->nullable();
            $table->json('current_snapshot')->nullable();
            $table->json('payload');
            $table->dateTime('occurred_at');
            $table->dateTime('created_at');

            $table->index(['subject_type', 'subject_id', 'occurred_at'], 'idx_subject_history');
            $table->index('event_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_event_logs');
    }
};
