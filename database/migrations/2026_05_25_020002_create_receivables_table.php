<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('description', 500);
            $table->decimal('amount', 15, 2);
            $table->date('due_date');
            $table->string('status', 20)->default('PENDING');
            $table->string('payer_name', 255)->nullable();
            $table->date('received_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'due_date'], 'idx_user_status_due');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receivables');
    }
};
