<?php

namespace App\Console\Commands;

use App\Models\Debt;
use App\Models\RecurringBill;
use App\Models\Scopes\UserScope;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendDueRemindersCommand extends Command
{
    protected $signature = 'reminders:send';
    protected $description = 'Send Telegram reminders 1 day before due debts and recurring bills.';

    public function handle(TelegramService $telegramService): int
    {
        $tomorrow = Carbon::tomorrow()->toDateString();
        $sent = 0;

        $dueBills = RecurringBill::withoutGlobalScope(UserScope::class)
            ->with('user')
            ->where('is_active', true)
            ->whereDate('next_due_date', $tomorrow)
            ->get();

        foreach ($dueBills as $bill) {
            if ($bill->user?->telegram_chat_id) {
                $telegramService->sendMessage(
                    $bill->user->telegram_chat_id,
                    "🔔 *تذكير: فاتورة متكررة مستحقة غداً*\n• {$bill->title}: *" . number_format((float) $bill->amount, 2) . " {$bill->currency}*"
                );
                $sent++;
            }
        }

        $dueDebts = Debt::withoutGlobalScope(UserScope::class)
            ->with('user')
            ->whereIn('status', ['open', 'partial'])
            ->whereDate('due_date', $tomorrow)
            ->get();

        foreach ($dueDebts as $debt) {
            if ($debt->user?->telegram_chat_id) {
                $direction = $debt->isLent() ? 'تحصيل من' : 'سداد لـ';
                $telegramService->sendMessage(
                    $debt->user->telegram_chat_id,
                    "🤝 *تذكير: موعد دين مستحق غداً*\n• {$direction} *{$debt->person_name}*: *" . number_format($debt->remainingAmount(), 2) . " {$debt->currency}*"
                );
                $sent++;
            }
        }

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
