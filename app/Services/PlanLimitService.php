<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Scopes\UserScope;
use App\Models\User;
use App\Models\Wallet;

class PlanLimitService
{
    public const FREE_MONTHLY_EXPENSES = 60;
    public const FREE_ACTIVE_CURRENCIES = 2;
    public const FREE_WALLETS = 1;

    public function canAddExpense(User $user): bool
    {
        if ($user->isPro()) {
            return true;
        }

        $now = $user->nowInTimezone();
        $startUtc = $now->copy()->startOfMonth()->utc();
        $endUtc = $now->copy()->endOfMonth()->utc();

        $count = Expense::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->whereBetween('spent_at', [$startUtc, $endUtc])
            ->count();

        return $count < self::FREE_MONTHLY_EXPENSES;
    }

    public function monthlyExpensesRemaining(User $user): ?int
    {
        if ($user->isPro()) {
            return null;
        }

        $now = $user->nowInTimezone();
        $count = Expense::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->whereBetween('spent_at', [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()])
            ->count();

        return max(0, self::FREE_MONTHLY_EXPENSES - $count);
    }

    public function canAddWallet(User $user): bool
    {
        if ($user->isPro()) {
            return true;
        }

        $count = Wallet::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->count();

        return $count < self::FREE_WALLETS;
    }

    public function maxActiveCurrencies(User $user): ?int
    {
        return $user->isPro() ? null : self::FREE_ACTIVE_CURRENCIES;
    }
}
