<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Shop::class;

    public function up(): void
    {
        Schema::create(ShopModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            // Internal (back-office) name — not client-facing.
            $table->string('name');
            // Shop kind: web|glovo.
            $table->string('type', 10);
            // Primary storefront domain; the API host is derived as api.{domain}.
            $table->string('domain')->unique();
            // Ordered locale list; the first entry is the default language.
            $table->json('languages');
            // Enabled client authorization methods (phone_otp|email_password|google).
            $table->json('auth_methods');

            $table->isActive();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ShopModel::table());
    }
};
