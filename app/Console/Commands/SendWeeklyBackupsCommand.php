<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\CsvExportService;
use App\Services\TelegramService;
use Illuminate\Console\Command;

class SendWeeklyBackupsCommand extends Command
{
    protected $signature = 'backup:send-telegram';
    protected $description = 'Send weekly CSV expense backups to linked Telegram users on Pro plan.';

    public function handle(CsvExportService $csvService, TelegramService $telegramService): int
    {
        $users = User::whereNotNull('telegram_chat_id')
            ->where('plan', 'pro')
            ->get();

        $sent = 0;

        foreach ($users as $user) {
            $now = $user->nowInTimezone();
            $csv = $csvService->generateCsvString(
                $user,
                $now->copy()->startOfYear()->utc(),
                $now->copy()->endOfDay()->utc()
            );

            $filename = "sarfy-backup-{$now->format('Y-m-d')}.csv";
            $telegramService->sendDocument(
                $user->telegram_chat_id,
                $filename,
                $csv,
                "💾 النسخة الاحتياطية الأسبوعية لمصاريفك ({$now->format('Y-m-d')})"
            );
            $sent++;
        }

        $this->info("Sent {$sent} weekly backups.");

        return self::SUCCESS;
    }
}
