<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->decimal('exchange_rate_to_usd', 18, 8);
            $table->decimal('amount_usd', 15, 4);
            $table->decimal('exchange_rate_to_base', 18, 8);
            $table->string('base_currency', 3);
            $table->decimal('amount_base', 15, 2);
            $table->boolean('is_manual_rate')->default(false);
            $table->string('description', 255)->nullable();
            $table->string('source', 20)->default('web'); // web, telegram, recurring
            $table->timestamp('spent_at');
            $table->timestamps();

            $table->index(['user_id', 'spent_at']);
            $table->index(['user_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
