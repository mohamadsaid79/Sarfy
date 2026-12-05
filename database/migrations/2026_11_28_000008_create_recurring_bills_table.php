<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->string('frequency', 20)->default('monthly'); // weekly, monthly, yearly
            $table->date('next_due_date');
            $table->boolean('auto_record')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_processed_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'next_due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_bills');
    }
};
