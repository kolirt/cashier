<?php

declare(strict_types=1);

use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Infrastructure\Persistence\Eloquent\Models\CertificateModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $entity = Certificate::class;

    public function up(): void
    {
        Schema::create(CertificateModel::table(), function (Blueprint $table) {
            $table->binaryUlid()->primary();

            $table->foreignBinaryUlid('region_id');

            $table->string('code', 64);

            $table->cents('nominal');
            $table->cents('balance');

            $table->timestamp('expires_at')->nullable();

            $table->string('status')->default('active');

            $table->timestamps();

            $table->foreign('region_id')
                ->references('id')
                ->on(RegionModel::table())
                ->cascadeOnDelete();

            $table->index('region_id');
            $table->index('status');

            $table->unique(['region_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(CertificateModel::table());
    }
};
