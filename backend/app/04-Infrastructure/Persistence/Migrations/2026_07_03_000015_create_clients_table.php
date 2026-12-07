<?php

declare(strict_types=1);

use App\Domain\Clients\Entities\Client\Client;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Client::class;

    public function up(): void
    {
        Schema::create(ClientModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('shop_id');

            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('google_id')->nullable();

            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();

            $table->text('note')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->foreign('shop_id')
                ->references('id')
                ->on(ShopModel::table())
                ->cascadeOnDelete();

            $table->index('shop_id');

            // MySQL allows multiple NULLs in a UNIQUE index, so nullable
            // identifiers stay unique-per-shop only when present.
            $table->unique(['shop_id', 'phone']);
            $table->unique(['shop_id', 'email']);
            $table->unique(['shop_id', 'google_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ClientModel::table());
    }
};
