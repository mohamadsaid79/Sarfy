<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Debt;
use App\Models\Expense;
use App\Models\FamilyTransfer;
use App\Models\RecurringBill;
use App\Models\SavingsGoal;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ExchangeRateService;
use App\Services\PlanLimitService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ExchangeRateService $fxService, PlanLimitService $planLimitService): View
    {
        $user = $request->user();
        $now = $user->nowInTimezone();
        $monthStartUtc = $now->copy()->startOfMonth()->utc();
        $monthEndUtc = $now->copy()->endOfMonth()->utc();

        $monthlyExpenses = Expense::with(['category', 'wallet'])
            ->whereBetween('spent_at', [$monthStartUtc, $monthEndUtc])
            ->orderByDesc('spent_at')
            ->get();

        $totalSpentBase = (float) $monthlyExpenses->sum('amount_base');
        $byCurrency = $monthlyExpenses->groupBy('currency')->map(fn ($g) => (float) $g->sum('amount'));

        $wallets = Wallet::orderByDesc('is_default')->orderBy('id')->get();
        $totalWalletBalanceBase = 0.0;
        foreach ($wallets as $wallet) {
            $conv = $fxService->convert((float) $wallet->balance, $wallet->currency, $user->base_currency);
            $totalWalletBalanceBase += $conv['amount_base'];
        }

        // Burn-rate stats
        $budget = (float) ($user->monthly_budget ?? 0);
        $burnPct = $budget > 0 ? round(($totalSpentBase / $budget) * 100, 1) : null;
        $daysLeft = max(1, $now->daysInMonth - $now->day + 1);
        $safeDaily = $budget > 0 ? round(max(0, $budget - $totalSpentBase) / $daysLeft, 2) : null;

        // Category breakdown for chart
        $categoryChart = $monthlyExpenses
            ->groupBy(fn ($e) => $e->category?->name ?? 'أخرى')
            ->map(fn ($g) => round((float) $g->sum('amount_base'), 2));

        // 6-Month FX Impact Chart: Historical Base vs Current Rate Revaluation
        $currentBaseRateToUsd = $fxService->getRateToUsd($user->base_currency);
        $fxLabels = [];
        $fxHistoricalSeries = [];
        $fxCurrentRevalSeries = [];

        for ($i = 5; $i >= 0; $i--) {
            $m = $now->copy()->subMonths($i);
            $mStart = $m->copy()->startOfMonth()->utc();
            $mEnd = $m->copy()->endOfMonth()->utc();

            $mExpenses = Expense::whereBetween('spent_at', [$mStart, $mEnd])->get();
            $histSum = (float) $mExpenses->sum('amount_base');
            $revalSum = (float) $mExpenses->sum(fn ($e) => (float) $e->amount_usd * $currentBaseRateToUsd);

            $fxLabels[] = $m->format('Y-m');
            $fxHistoricalSeries[] = round($histSum, 2);
            $fxCurrentRevalSeries[] = round($revalSum, 2);
        }

        $categories = Category::orderBy('id')->get();
        $recentTransactions = WalletTransaction::with('wallet')
            ->orderByDesc('occurred_at')
            ->limit(6)
            ->get();

        // Additional quick overview metrics
        $openDebts = Debt::whereIn('status', ['open', 'partial'])->get();
        $totalLentBase = 0.0;
        $totalBorrowedBase = 0.0;
        foreach ($openDebts as $d) {
            $conv = $fxService->convert($d->remainingAmount(), $d->currency, $user->base_currency);
            if ($d->type === 'lent') {
                $totalLentBase += $conv['amount_base'];
            } else {
                $totalBorrowedBase += $conv['amount_base'];
            }
        }

        $dueRecurringCount = RecurringBill::where('is_active', true)
            ->whereDate('next_due_date', '<=', $now->copy()->addDays(7)->toDateString())
            ->count();

        $familyMonthBase = (float) FamilyTransfer::where('month_key', $now->format('Y-m'))
            ->sum('amount_base');

        $activeSavingsCount = SavingsGoal::where('status', 'active')->count();

        return view('dashboard', [
            'user' => $user,
            'now' => $now,
            'totalSpentBase' => $totalSpentBase,
            'byCurrency' => $byCurrency,
            'wallets' => $wallets,
            'totalWalletBalanceBase' => $totalWalletBalanceBase,
            'budget' => $budget,
            'burnPct' => $burnPct,
            'safeDaily' => $safeDaily,
            'monthlyExpenses' => $monthlyExpenses->take(8),
            'recentTransactions' => $recentTransactions,
            'categories' => $categories,
            'activeCurrencies' => $user->getActiveCurrenciesList(),
            'categoryChart' => $categoryChart,
            'fxLabels' => $fxLabels,
            'fxHistoricalSeries' => $fxHistoricalSeries,
            'fxCurrentRevalSeries' => $fxCurrentRevalSeries,
            'remainingFreeExpenses' => $planLimitService->monthlyExpensesRemaining($user),
            'totalLentBase' => round($totalLentBase, 2),
            'totalBorrowedBase' => round($totalBorrowedBase, 2),
            'dueRecurringCount' => $dueRecurringCount,
            'familyMonthBase' => round($familyMonthBase, 2),
            'activeSavingsCount' => $activeSavingsCount,
        ]);
    }
}
