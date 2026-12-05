<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->decimal('monthly_budget', 15, 2)->nullable()->after('color');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->string('receipt_path', 255)->nullable()->after('source');
        });

        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->decimal('target_amount', 15, 2);
            $table->decimal('saved_amount', 15, 2)->default(0);
            $table->string('currency', 3);
            $table->date('target_date')->nullable();
            $table->string('status', 20)->default('active'); // active, completed
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_goals');

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('receipt_path');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('monthly_budget');
        });
    }
};
