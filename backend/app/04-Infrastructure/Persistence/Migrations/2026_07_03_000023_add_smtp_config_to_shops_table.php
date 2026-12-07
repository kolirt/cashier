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
            // Per-shop SMTP credentials, encrypted at rest (see the
            // `encrypted:array` cast on ShopModel). Optional; Glovo shops send
            // no client mail and leave it null.
            $table->text('smtp_config')->nullable()->after('auth_methods');
        });
    }

    public function down(): void
    {
        Schema::table(ShopModel::table(), function (Blueprint $table) {
            $table->dropColumn('smtp_config');
        });
    }
};
