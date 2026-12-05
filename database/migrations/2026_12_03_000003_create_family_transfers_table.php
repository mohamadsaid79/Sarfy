<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender_name', 100);
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->decimal('exchange_rate_to_base', 18, 6);
            $table->decimal('amount_base', 15, 2);
            $table->decimal('exchange_rate_to_usd', 18, 8);
            $table->decimal('amount_usd', 15, 4);
            $table->string('month_key', 7);
            $table->date('received_at');
            $table->boolean('deposit_to_wallet')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'month_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_transfers');
    }
};
