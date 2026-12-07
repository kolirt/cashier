<?php

declare(strict_types=1);

use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Infrastructure\Persistence\Eloquent\Models\BalanceTypeModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientBalanceModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = ClientBalance::class;

    public function up(): void
    {
        Schema::create(ClientBalanceModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('client_id');
            $table->foreignBinaryUlid('balance_type_id');

            $table->cents('balance')->default(0);

            $table->timestamps();

            $table->foreign('client_id')
                ->references('id')
                ->on(ClientModel::table())
                ->cascadeOnDelete();

            $table->foreign('balance_type_id')
                ->references('id')
                ->on(BalanceTypeModel::table())
                ->cascadeOnDelete();

            $table->unique(['client_id', 'balance_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ClientBalanceModel::table());
    }
};
