<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->decimal('total_amount', 15, 2);
            $table->string('currency', 3);
            $table->boolean('paid_by_me')->default(true);
            $table->date('spent_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'spent_at']);
        });

        Schema::create('shared_expense_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shared_expense_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('share_amount', 15, 2);
            $table->boolean('is_settled')->default(false);
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shared_expense_participants');
        Schema::dropIfExists('shared_expenses');
    }
};
