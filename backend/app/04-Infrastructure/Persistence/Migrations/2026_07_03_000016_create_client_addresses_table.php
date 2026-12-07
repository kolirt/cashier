<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\ClientAddressModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(ClientAddressModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('client_id');

            // Region/city are optional geography references; no FK — the address
            // is a free-form projection maintained by the storefront.
            $table->binaryUlid('region_id')->nullable();
            $table->binaryUlid('city_id')->nullable();

            $table->string('street')->nullable();
            $table->string('house')->nullable();
            $table->string('flat')->nullable();
            $table->string('floor')->nullable();
            $table->string('porch')->nullable();
            $table->string('doorphone')->nullable();

            $table->text('note')->nullable();

            $table->coordinates();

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
        Schema::dropIfExists(ClientAddressModel::table());
    }
};
