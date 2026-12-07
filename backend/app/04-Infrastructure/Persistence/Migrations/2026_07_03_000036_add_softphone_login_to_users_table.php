<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Softphone/ATS login of the operator. Inbound call webhooks carry
            // this login; we resolve the CRM user by it to push the incoming
            // call to their private call-center channel.
            $table->string('softphone_login', 100)->nullable()->index()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('softphone_login');
        });
    }
};
