<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\CsvExportService;
use App\Services\ExchangeRateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ExchangeRateService $exchangeRateService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->input('month', $user->nowInTimezone()->format('Y-m'));

        return view('reports.index', $this->buildMonthlyReportData($user, $month));
    }

    public function exportCsv(Request $request, CsvExportService $csvService): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        $currentMonth = $user->nowInTimezone()->format('Y-m');
        $month = $request->input('month', $currentMonth);

        if (!$user->isPro() && $month !== $currentMonth) {
            return back()->withErrors(['month' => 'الباقة المجانية تتيح تصدير CSV للشهر الحالي فقط. قم بالترقية إلى Pro لتصدير الشهور السابقة.']);
        }

        $m = Carbon::createFromFormat('Y-m', $month, $user->timezone ?: 'UTC');

        return $csvService->streamMonthlyCsv(
            $user,
            $m->copy()->startOfMonth()->utc(),
            $m->copy()->endOfMonth()->utc(),
            "sarfy-report-{$month}.csv"
        );
    }

    public function statement(Request $request): View
    {
        $user = $request->user();
        $month = $request->input('month', $user->nowInTimezone()->format('Y-m'));

        return view('reports.statement', $this->buildMonthlyReportData($user, $month));
    }

    public function verify(Request $request): View
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'رابط التحقق من التقرير غير صالح أو تم تعديله.');
        }

        return view('reports.verify', [
            'title' => (string) $request->query('title', 'تقرير مالي'),
            'issued' => (string) $request->query('issued', ''),
            'owner' => (string) $request->query('user', ''),
            'reportUrl' => (string) $request->query('url', route('reports.index')),
        ]);
    }

    protected function buildMonthlyReportData(User $user, string $month): array
    {
        $tz = $user->timezone ?: 'UTC';
        $m = Carbon::createFromFormat('Y-m', $month, $tz);
        $fromUtc = $m->copy()->startOfMonth()->utc();
        $toUtc = $m->copy()->endOfMonth()->utc();
        $baseCurrency = strtoupper($user->base_currency ?: 'TRY');

        $expenses = Expense::with(['category', 'wallet'])
            ->whereBetween('spent_at', [$fromUtc, $toUtc])
            ->orderByDesc('spent_at')
            ->get();

        $walletTransactions = WalletTransaction::with(['wallet', 'relatedWallet'])
            ->whereBetween('occurred_at', [$fromUtc, $toUtc])
            ->orderByDesc('occurred_at')
            ->get();

        $deposits = $walletTransactions->where('type', 'deposit')->values()->map(function (WalletTransaction $tx) use ($baseCurrency) {
            $conv = $this->exchangeRateService->convert((float) $tx->amount, $tx->currency, $baseCurrency);
            $txUsd = $tx->usd_amount !== null
                ? (float) $tx->usd_amount
                : ($tx->exchange_rate_to_usd > 0 ? round((float) $tx->amount / (float) $tx->exchange_rate_to_usd, 2) : $conv['amount_usd']);

            return [
                'tx' => $tx,
                'amount_base' => $conv['amount_base'],
                'amount_usd' => $txUsd,
            ];
        });

        $usdInflows = $walletTransactions->filter(function (WalletTransaction $tx) {
            if ($tx->type === 'deposit' && (strtoupper($tx->currency) === 'USD' || $tx->is_usd_source)) {
                return true;
            }
            if ($tx->type === 'transfer_in' && ($tx->is_usd_source || strtoupper((string) $tx->relatedWallet?->currency) === 'USD')) {
                return true;
            }
            return false;
        })->values()->map(function (WalletTransaction $tx) use ($baseCurrency) {
            $usdAmount = $tx->usd_amount !== null
                ? (float) $tx->usd_amount
                : (strtoupper($tx->currency) === 'USD'
                    ? (float) $tx->amount
                    : ($tx->exchange_rate_to_usd > 0 ? round((float) $tx->amount / (float) $tx->exchange_rate_to_usd, 2) : 0));

            $conv = $this->exchangeRateService->convert((float) $tx->amount, $tx->currency, $baseCurrency);

            return [
                'tx' => $tx,
                'usd_amount' => round($usdAmount, 2),
                'amount_base' => $conv['amount_base'],
            ];
        });

        $totalBase = round((float) $expenses->sum('amount_base'), 2);
        $totalUsd = round((float) $expenses->sum('amount_usd'), 2);
        $totalDepositsBase = round((float) $deposits->sum('amount_base'), 2);
        $totalDepositsUsd = round((float) $deposits->sum('amount_usd'), 2);
        $totalUsdReceived = round((float) $usdInflows->sum('usd_amount'), 2);
        $totalUsdReceivedBase = round((float) $usdInflows->sum('amount_base'), 2);

        $depositsByWallet = $deposits->groupBy(fn ($row) => $row['tx']->wallet?->name ?? 'محفظة')
            ->map(function ($group) {
                $first = $group->first()['tx'];
                return [
                    'wallet_name' => $first->wallet?->name ?? 'محفظة',
                    'currency' => $first->currency,
                    'count' => $group->count(),
                    'total_amount' => round((float) $group->sum(fn ($r) => (float) $r['tx']->amount), 2),
                    'total_usd' => round((float) $group->sum('amount_usd'), 2),
                    'total_base' => round((float) $group->sum('amount_base'), 2),
                ];
            })->values();

        // Month-over-Month Comparison vs previous month
        $prevM = $m->copy()->subMonth();
        $prevExpenses = Expense::with('category')
            ->whereBetween('spent_at', [$prevM->copy()->startOfMonth()->utc(), $prevM->copy()->endOfMonth()->utc()])
            ->get();
        $prevTotalBase = round((float) $prevExpenses->sum('amount_base'), 2);
        $momExpensesDiffPct = $prevTotalBase > 0 ? round((($totalBase - $prevTotalBase) / $prevTotalBase) * 100, 1) : null;

        $currByCat = $expenses->groupBy(fn ($e) => $e->category?->name ?? 'أخرى')->map(fn ($g) => round((float) $g->sum('amount_base'), 2));
        $prevByCat = $prevExpenses->groupBy(fn ($e) => $e->category?->name ?? 'أخرى')->map(fn ($g) => round((float) $g->sum('amount_base'), 2));
        $allCatNames = $currByCat->keys()->merge($prevByCat->keys())->unique()->values();

        $momCategories = $allCatNames->map(function ($catName) use ($currByCat, $prevByCat) {
            $curr = (float) ($currByCat[$catName] ?? 0);
            $prev = (float) ($prevByCat[$catName] ?? 0);
            $pct = $prev > 0 ? round((($curr - $prev) / $prev) * 100, 1) : null;
            return [
                'name' => $catName,
                'current' => $curr,
                'previous' => $prev,
                'diff' => round($curr - $prev, 2),
                'pct' => $pct,
            ];
        })->sortByDesc('current')->values();

        return [
            'user' => $user,
            'month' => $month,
            'prevMonth' => $prevM->format('Y-m'),
            'expenses' => $expenses,
            'totalBase' => $totalBase,
            'prevTotalBase' => $prevTotalBase,
            'momExpensesDiffPct' => $momExpensesDiffPct,
            'momCategories' => $momCategories,
            'totalUsd' => $totalUsd,
            'byCurrency' => $expenses->groupBy('currency')->map(fn ($g) => $g->sum('amount')),
            'deposits' => $deposits,
            'depositsByWallet' => $depositsByWallet,
            'totalDepositsBase' => $totalDepositsBase,
            'totalDepositsUsd' => $totalDepositsUsd,
            'usdInflows' => $usdInflows,
            'totalUsdReceived' => $totalUsdReceived,
            'totalUsdReceivedBase' => $totalUsdReceivedBase,
            'netCashFlowBase' => round($totalDepositsBase - $totalBase, 2),
            'walletTransactions' => $walletTransactions,
        ];
    }
}
