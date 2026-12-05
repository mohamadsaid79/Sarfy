<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('base_currency', 3)->default('TRY')->after('password');
            $table->json('active_currencies')->nullable()->after('base_currency');
            $table->string('timezone', 64)->default('Europe/Istanbul')->after('active_currencies');
            $table->string('telegram_chat_id', 64)->nullable()->unique()->after('timezone');
            $table->string('telegram_username', 64)->nullable()->after('telegram_chat_id');
            $table->string('telegram_link_token', 64)->nullable()->index()->after('telegram_username');
            $table->timestamp('telegram_link_expires_at')->nullable()->after('telegram_link_token');
            $table->decimal('monthly_budget', 15, 2)->nullable()->after('telegram_link_expires_at');
            $table->string('burn_rate_alert_sent_month', 7)->nullable()->after('monthly_budget');
            $table->string('plan', 16)->default('free')->after('burn_rate_alert_sent_month');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'base_currency',
                'active_currencies',
                'timezone',
                'telegram_chat_id',
                'telegram_username',
                'telegram_link_token',
                'telegram_link_expires_at',
                'monthly_budget',
                'burn_rate_alert_sent_month',
                'plan',
            ]);
        });
    }
};
