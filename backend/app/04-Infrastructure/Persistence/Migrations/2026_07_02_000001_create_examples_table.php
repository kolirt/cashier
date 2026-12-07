<?php

declare(strict_types=1);

use App\Domain\Example\Entities\Example\Example;
use App\Infrastructure\Persistence\Eloquent\Models\ExampleModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Example::class;

    public function up(): void
    {
        Schema::create(ExampleModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->string('name');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ExampleModel::table());
    }
};
