<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->boolean('is_usd_source')->default(false)->after('exchange_rate_to_usd');
            $table->decimal('usd_amount', 15, 2)->nullable()->after('is_usd_source');
        });
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropColumn(['is_usd_source', 'usd_amount']);
        });
    }
};
