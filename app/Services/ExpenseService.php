<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Scopes\UserScope;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ExpenseService
{
    public function __construct(
        protected ExchangeRateService $exchangeRateService,
        protected WalletService $walletService,
        protected PlanLimitService $planLimitService,
        protected TelegramService $telegramService
    ) {}

    public function createExpense(User $user, array $data): Expense
    {
        if (!$this->planLimitService->canAddExpense($user)) {
            throw new RuntimeException('لقد وصلت للحد الشهري المجاني (60 مصروفاً). قم بالترقية إلى Pro للاستمرار.');
        }

        $currency = strtoupper($data['currency'] ?? $user->base_currency ?? 'TRY');
        $baseCurrency = strtoupper($user->base_currency ?? 'TRY');
        $amount = (float) $data['amount'];
        $manualRate = isset($data['manual_rate_to_base']) && is_numeric($data['manual_rate_to_base']) && (float) $data['manual_rate_to_base'] > 0
            ? (float) $data['manual_rate_to_base']
            : null;

        $fx = $this->exchangeRateService->convert($amount, $currency, $baseCurrency, $manualRate);

        $wallet = $this->resolveWallet($user, $data['wallet_id'] ?? null, $currency);

        $spentAt = isset($data['spent_at'])
            ? Carbon::parse($data['spent_at'], $user->timezone ?: 'UTC')->utc()
            : Carbon::now();

        $expense = DB::transaction(function () use ($user, $wallet, $data, $amount, $currency, $baseCurrency, $fx, $manualRate, $spentAt) {
            $expense = Expense::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet?->id,
                'category_id' => $data['category_id'] ?? null,
                'amount' => $amount,
                'currency' => $currency,
                'exchange_rate_to_usd' => $fx['exchange_rate_to_usd'],
                'amount_usd' => $fx['amount_usd'],
                'exchange_rate_to_base' => $fx['exchange_rate_to_base'],
                'base_currency' => $baseCurrency,
                'amount_base' => $fx['amount_base'],
                'is_manual_rate' => $manualRate !== null,
                'description' => $data['description'] ?? null,
                'source' => $data['source'] ?? 'web',
                'receipt_path' => $data['receipt_path'] ?? null,
                'spent_at' => $spentAt,
            ]);

            if ($wallet) {
                $this->walletService->deductForExpense($wallet, $expense);
            }

            return $expense;
        });

        $this->checkBurnRateAlert($user);
        $this->checkCategoryBudgetAlert($user, $expense->category_id);

        return $expense;
    }

    public function updateExpense(Expense $expense, array $data): Expense
    {
        $user = $expense->user ?? User::findOrFail($expense->user_id);
        $currency = strtoupper($data['currency'] ?? $expense->currency);
        $baseCurrency = strtoupper($user->base_currency ?? 'TRY');
        $amount = (float) $data['amount'];
        $manualRate = isset($data['manual_rate_to_base']) && is_numeric($data['manual_rate_to_base']) && (float) $data['manual_rate_to_base'] > 0
            ? (float) $data['manual_rate_to_base']
            : null;

        $fx = $this->exchangeRateService->convert($amount, $currency, $baseCurrency, $manualRate);
        $wallet = $this->resolveWallet($user, $data['wallet_id'] ?? $expense->wallet_id, $currency);

        $spentAt = isset($data['spent_at'])
            ? Carbon::parse($data['spent_at'], $user->timezone ?: 'UTC')->utc()
            : $expense->spent_at;

        return DB::transaction(function () use ($expense, $wallet, $data, $amount, $currency, $baseCurrency, $fx, $manualRate, $spentAt) {
            // Reverse previous wallet deduction before applying updated values
            $this->walletService->reverseExpense($expense);

            if (!empty($data['receipt_path']) && $expense->receipt_path && $expense->receipt_path !== $data['receipt_path']) {
                Storage::disk('public')->delete($expense->receipt_path);
            }

            $expense->update([
                'wallet_id' => $wallet?->id,
                'category_id' => $data['category_id'] ?? null,
                'amount' => $amount,
                'currency' => $currency,
                'exchange_rate_to_usd' => $fx['exchange_rate_to_usd'],
                'amount_usd' => $fx['amount_usd'],
                'exchange_rate_to_base' => $fx['exchange_rate_to_base'],
                'base_currency' => $baseCurrency,
                'amount_base' => $fx['amount_base'],
                'is_manual_rate' => $manualRate !== null,
                'description' => $data['description'] ?? null,
                'receipt_path' => $data['receipt_path'] ?? $expense->receipt_path,
                'spent_at' => $spentAt,
            ]);

            if ($wallet) {
                $this->walletService->deductForExpense($wallet, $expense);
            }

            return $expense->fresh();
        });
    }

    public function deleteExpense(Expense $expense): void
    {
        DB::transaction(function () use ($expense) {
            $this->walletService->reverseExpense($expense);
            if ($expense->receipt_path) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            $expense->delete();
        });
    }

    protected function resolveWallet(User $user, ?int $walletId, string $currency): ?Wallet
    {
        if ($walletId) {
            return Wallet::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->find($walletId);
        }

        return Wallet::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->where('currency', $currency)
            ->first()
            ?? Wallet::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->where('is_default', true)
                ->first()
            ?? Wallet::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->first();
    }

    public function checkBurnRateAlert(User $user): void
    {
        if (!$user->monthly_budget || (float) $user->monthly_budget <= 0 || !$user->telegram_chat_id) {
            return;
        }

        $now = $user->nowInTimezone();
        $monthKey = $now->format('Y-m');

        if ($user->burn_rate_alert_sent_month === $monthKey) {
            return;
        }

        $totalSpentBase = (float) Expense::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->whereBetween('spent_at', [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()])
            ->sum('amount_base');

        $budget = (float) $user->monthly_budget;
        $ratio = ($totalSpentBase / $budget) * 100;

        if ($ratio >= 75) {
            $remaining = max(0, $budget - $totalSpentBase);
            $daysLeft = max(1, $now->daysInMonth - $now->day + 1);
            $safeDaily = round($remaining / $daysLeft, 2);

            $msg = "⚠️ *تنبيه معدل الصرف (Burn-Rate Alert)*\n"
                . "لقد استهلكت *" . round($ratio, 1) . "%* من ميزانيتك الشهرية!\n"
                . "• المصروف الحالي: " . number_format($totalSpentBase, 2) . " {$user->base_currency}\n"
                . "• سقف الميزانية: " . number_format($budget, 2) . " {$user->base_currency}\n"
                . "• المتبقي: " . number_format($remaining, 2) . " {$user->base_currency}\n"
                . "• الحد اليومي الآمن لباقي الشهر: *" . number_format($safeDaily, 2) . " {$user->base_currency}/يوم*";

            $this->telegramService->sendMessage($user->telegram_chat_id, $msg);

            $user->forceFill(['burn_rate_alert_sent_month' => $monthKey])->save();
        }
    }

    public function checkCategoryBudgetAlert(User $user, ?int $categoryId): void
    {
        if (!$categoryId || !$user->telegram_chat_id) {
            return;
        }

        $category = Category::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->find($categoryId);

        if (!$category || !$category->monthly_budget || (float) $category->monthly_budget <= 0) {
            return;
        }

        $now = $user->nowInTimezone();
        $cacheKey = "cat_budget_alert:{$user->id}:{$category->id}:{$now->format('Y-m')}";
        if (Cache::has($cacheKey)) {
            return;
        }

        $spentBase = (float) Expense::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->where('category_id', $category->id)
            ->whereBetween('spent_at', [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()])
            ->sum('amount_base');

        $budget = (float) $category->monthly_budget;
        $pct = ($spentBase / $budget) * 100;

        if ($pct >= 80) {
            $msg = "📊 *تنبيه ميزانية التصنيف ({$category->icon} {$category->name})*\n"
                . "لقد استهلكت *" . round($pct, 1) . "%* من ميزانية هذا التصنيف!\n"
                . "• المصروف: " . number_format($spentBase, 2) . " {$user->base_currency}\n"
                . "• الميزانية: " . number_format($budget, 2) . " {$user->base_currency}";

            $this->telegramService->sendMessage($user->telegram_chat_id, $msg);
            Cache::put($cacheKey, true, now()->endOfMonth());
        }
    }
}
