<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cached_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cached_account_id_local')
                ->constrained('cached_accounts')
                ->cascadeOnDelete();
            $table->string('pluggy_transaction_id', 50)->unique();
            $table->string('pluggy_account_id', 50);
            $table->string('description', 500);
            $table->decimal('amount', 15, 2);
            $table->date('date');
            $table->string('type', 10);
            $table->string('category', 120)->nullable();
            $table->decimal('balance_after', 15, 2)->nullable();
            $table->boolean('is_ignored')->default(false);
            $table->timestamp('last_synced_at');
            $table->timestamps();

            $table->index(['user_id', 'date'], 'idx_user_date');
            $table->index(['cached_account_id_local', 'date'], 'idx_account_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cached_transactions');
    }
};
