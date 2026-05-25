<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pluggy_bridge_tokens', function (Blueprint $table) {
            $table->timestamp('last_renew_attempt_at')->nullable()->after('last_used_at');
            $table->text('last_renew_error')->nullable()->after('last_renew_attempt_at');
        });
    }

    public function down(): void
    {
        Schema::table('pluggy_bridge_tokens', function (Blueprint $table) {
            $table->dropColumn(['last_renew_attempt_at', 'last_renew_error']);
        });
    }
};
