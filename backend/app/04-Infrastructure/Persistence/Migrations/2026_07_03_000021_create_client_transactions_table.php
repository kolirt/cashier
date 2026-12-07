<?php

declare(strict_types=1);

use App\Domain\Loyalty\Entities\ClientTransaction\ClientTransaction;
use App\Infrastructure\Persistence\Eloquent\Models\ClientBalanceModel;
use App\Infrastructure\Persistence\Eloquent\Models\ClientTransactionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = ClientTransaction::class;

    public function up(): void
    {
        Schema::create(ClientTransactionModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('balance_id');

            $table->string('type');

            // Signed delta (+credit / -debit) and the balance snapshot after it.
            $table->cents('amount');
            $table->cents('balance_after');

            // Optional order reference. No FK — orders arrive at stage 10.
            $table->binaryUlid('order_id')->nullable()->index();

            $table->string('source')->nullable();
            $table->string('note')->nullable();

            $table->timestamps();

            $table->foreign('balance_id')
                ->references('id')
                ->on(ClientBalanceModel::table())
                ->cascadeOnDelete();

            $table->index('balance_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ClientTransactionModel::table());
    }
};
