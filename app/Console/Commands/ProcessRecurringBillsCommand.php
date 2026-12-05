<?php

namespace App\Console\Commands;

use App\Models\RecurringBill;
use App\Models\Scopes\UserScope;
use App\Services\ExpenseService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ProcessRecurringBillsCommand extends Command
{
    protected $signature = 'bills:process';
    protected $description = 'Process due recurring bills and send Telegram reminders or auto-record expenses.';

    public function handle(ExpenseService $expenseService, TelegramService $telegramService): int
    {
        $today = Carbon::today();
        $bills = RecurringBill::withoutGlobalScope(UserScope::class)
            ->with('user')
            ->where('is_active', true)
            ->whereDate('next_due_date', '<=', $today)
            ->get();

        $processed = 0;

        foreach ($bills as $bill) {
            $user = $bill->user;
            if (!$user) {
                continue;
            }

            if ($bill->auto_record) {
                try {
                    $expenseService->createExpense($user, [
                        'amount' => $bill->amount,
                        'currency' => $bill->currency,
                        'wallet_id' => $bill->wallet_id,
                        'category_id' => $bill->category_id,
                        'description' => $bill->title . ' (فاتورة متكررة)',
                        'source' => 'recurring',
                    ]);

                    if ($user->telegram_chat_id) {
                        $telegramService->sendMessage(
                            $user->telegram_chat_id,
                            "🔁 *تم تسجيل فاتورة متكررة تلقائياً*\n• {$bill->title}: *" . number_format((float) $bill->amount, 2) . " {$bill->currency}*"
                        );
                    }
                } catch (\Throwable $e) {
                    $this->warn("Bill #{$bill->id} skipped: " . $e->getMessage());
                }
            } elseif ($user->telegram_chat_id) {
                $telegramService->sendMessage(
                    $user->telegram_chat_id,
                    "🔔 *تذكير بموعد فاتورة متكررة*\n• {$bill->title}: *" . number_format((float) $bill->amount, 2) . " {$bill->currency}*"
                );
            }

            $nextDate = match ($bill->frequency) {
                'weekly' => $bill->next_due_date->copy()->addWeek(),
                'yearly' => $bill->next_due_date->copy()->addYear(),
                default => $bill->next_due_date->copy()->addMonth(),
            };

            $bill->forceFill([
                'next_due_date' => $nextDate,
                'last_processed_at' => now(),
            ])->save();

            $processed++;
        }

        $this->info("Processed {$processed} recurring bills.");

        return self::SUCCESS;
    }
}
