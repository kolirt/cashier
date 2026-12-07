<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(ShopModel::table(), function (Blueprint $table) {
            // Glovo shops are inbound-only integration points and carry no
            // storefront domain. The unique index tolerates multiple NULLs
            // (MySQL and SQLite both allow repeated NULLs under UNIQUE).
            $table->string('domain')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table(ShopModel::table(), function (Blueprint $table) {
            $table->string('domain')->nullable(false)->change();
        });
    }
};
