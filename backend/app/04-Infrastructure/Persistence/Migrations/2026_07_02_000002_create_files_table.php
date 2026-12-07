<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(FileModel::table(), function (Blueprint $table) {
            $table->uuid()->primary();

            $table->string('src');
            $table->integer('size');

            $table->string('mime_type');
            $table->string('extension');

            $table->string('name')->nullable();
            $table->string('alt')->nullable();

            $table->binaryUlid('fileable_id');
            $table->string('fileable_type');
            $table->string('index')->nullable();

            $table->timestamps();

            $table->index(['fileable_id', 'fileable_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(FileModel::table());
    }
};
