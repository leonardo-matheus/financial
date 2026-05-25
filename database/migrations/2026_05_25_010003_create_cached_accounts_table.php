<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cached_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pluggy_item_id_local')
                ->constrained('pluggy_items')
                ->cascadeOnDelete();
            $table->string('pluggy_account_id', 50)->unique();
            $table->string('name', 190);
            $table->string('type', 20);
            $table->string('subtype', 40)->nullable();
            $table->string('number', 50)->nullable();
            $table->decimal('balance', 15, 2)->default(0);
            $table->char('currency', 3)->default('BRL');
            $table->boolean('is_visible')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_visible'], 'idx_user_visible');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cached_accounts');
    }
};
