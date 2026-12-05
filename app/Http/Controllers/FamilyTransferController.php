<?php

namespace App\Http\Controllers;

use App\Models\FamilyTransfer;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\CsvExportService;
use App\Services\ExchangeRateService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FamilyTransferController extends Controller
{
    public function __construct(
        protected ExchangeRateService $exchangeRateService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $selectedMonth = $request->input('month'); // null = all months

        $data = $this->buildReportData($user, $selectedMonth);

        return view('family_transfers.index', array_merge($data, [
            'wallets' => Wallet::orderByDesc('is_default')->get(),
            'activeCurrencies' => $user->getActiveCurrenciesList(),
            'currentRates' => $this->getRatesToBase($user),
        ]));
    }

    public function store(Request $request, WalletService $walletService): RedirectResponse
    {
        $user = $request->user();
        $baseCurrency = strtoupper($user->base_currency ?: 'TRY');

        $validated = $request->validate([
            'sender_name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'exchange_rate_to_base' => ['nullable', 'numeric', 'min:0.000001'],
            'received_at' => ['required', 'date'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
            'deposit_to_wallet' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof_image' => ['nullable', 'image', 'max:4096'],
        ]);

        $proofPath = $request->hasFile('proof_image')
            ? $request->file('proof_image')->store('family-proofs', 'public')
            : null;

        $currency = strtoupper($validated['currency']);
        $amount = (float) $validated['amount'];
        $manualRate = isset($validated['exchange_rate_to_base']) && (float) $validated['exchange_rate_to_base'] > 0
            ? (float) $validated['exchange_rate_to_base']
            : null;

        $fx = $this->exchangeRateService->convert($amount, $currency, $baseCurrency, $manualRate);
        $receivedDate = Carbon::parse($validated['received_at']);
        $depositToWallet = $request->boolean('deposit_to_wallet') && !empty($validated['wallet_id']);

        DB::transaction(function () use ($validated, $currency, $baseCurrency, $amount, $fx, $receivedDate, $depositToWallet, $walletService, $proofPath) {
            $transfer = FamilyTransfer::create([
                'wallet_id' => $validated['wallet_id'] ?? null,
                'sender_name' => trim($validated['sender_name']),
                'amount' => $amount,
                'currency' => $currency,
                'exchange_rate_to_base' => $fx['exchange_rate_to_base'],
                'amount_base' => $fx['amount_base'],
                'exchange_rate_to_usd' => $fx['exchange_rate_to_usd'],
                'amount_usd' => $fx['amount_usd'],
                'month_key' => $receivedDate->format('Y-m'),
                'received_at' => $receivedDate->toDateString(),
                'deposit_to_wallet' => $depositToWallet,
                'notes' => $validated['notes'] ?? null,
                'proof_image_path' => $proofPath,
            ]);

            if ($depositToWallet && $transfer->wallet_id) {
                $wallet = Wallet::lockForUpdate()->findOrFail($transfer->wallet_id);
                $walletCurrency = strtoupper($wallet->currency);

                if ($walletCurrency === $currency) {
                    $depositAmount = $amount;
                } elseif ($walletCurrency === $baseCurrency) {
                    $depositAmount = $fx['amount_base'];
                } else {
                    $depositAmount = $this->exchangeRateService->convert($amount, $currency, $walletCurrency)['amount_base'];
                }

                $isUsdSource = $currency === 'USD';
                $tx = $walletService->deposit(
                    $wallet,
                    $depositAmount,
                    "حوالة من الأهل ({$transfer->sender_name})",
                    $receivedDate,
                    $isUsdSource,
                    $isUsdSource ? $amount : null
                );

                $transfer->update(['wallet_transaction_id' => $tx->id]);
            }
        });

        return back()->with('status', "تم تسجيل المبلغ المستلم من ({$validated['sender_name']}) وسعر الصرف بنجاح.");
    }

    public function report(Request $request): View
    {
        $user = $request->user();
        $selectedMonth = $request->input('month');

        return view('family_transfers.report', $this->buildReportData($user, $selectedMonth));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $selectedMonth = $request->input('month');
        $data = $this->buildReportData($user, $selectedMonth);
        $baseCurrency = $data['baseCurrency'];

        $filename = $selectedMonth
            ? "sarfy-family-transfers-{$selectedMonth}.csv"
            : 'sarfy-family-transfers-all-months.csv';

        return response()->streamDownload(function () use ($data, $baseCurrency) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, CsvExportService::UTF8_BOM);

            fputcsv($handle, [
                'الشهر',
                'تاريخ الاستلام',
                'المرسل',
                'المبلغ',
                'العملة',
                'سعر الصرف المسجل (' . $baseCurrency . ')',
                'المعادل بالدولار (USD)',
                'المعادل بالعملة الأساسية (' . $baseCurrency . ')',
                'ملاحظات',
            ]);

            foreach ($data['transfers'] as $t) {
                fputcsv($handle, [
                    $t->month_key,
                    $t->received_at->format('Y-m-d'),
                    $t->sender_name,
                    number_format((float) $t->amount, 2, '.', ''),
                    $t->currency,
                    number_format((float) $t->exchange_rate_to_base, 4, '.', ''),
                    number_format((float) $t->amount_usd, 2, '.', ''),
                    number_format((float) $t->amount_base, 2, '.', ''),
                    $t->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(FamilyTransfer $familyTransfer): RedirectResponse
    {
        DB::transaction(function () use ($familyTransfer) {
            if ($familyTransfer->wallet_transaction_id) {
                $tx = WalletTransaction::find($familyTransfer->wallet_transaction_id);
                if ($tx) {
                    $wallet = Wallet::lockForUpdate()->find($tx->wallet_id);
                    if ($wallet) {
                        $wallet->balance = round((float) $wallet->balance - (float) $tx->amount, 2);
                        $wallet->save();
                    }
                    $tx->delete();
                }
            }

            if ($familyTransfer->proof_image_path) {
                Storage::disk('public')->delete($familyTransfer->proof_image_path);
            }

            $familyTransfer->delete();
        });

        return back()->with('status', 'تم حذف سجل الحوالة وعكس أي إيداع مرتبط بالمحفظة.');
    }

    protected function buildReportData(User $user, ?string $selectedMonth): array
    {
        $baseCurrency = strtoupper($user->base_currency ?: 'TRY');

        $allMonths = FamilyTransfer::select('month_key')
            ->distinct()
            ->orderByDesc('month_key')
            ->pluck('month_key');

        $query = FamilyTransfer::with('wallet')
            ->orderByDesc('month_key')
            ->orderByDesc('received_at')
            ->orderByDesc('id');

        if ($selectedMonth && preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $query->where('month_key', $selectedMonth);
        } else {
            $selectedMonth = null;
        }

        $transfers = $query->get();

        $monthlySummary = $transfers->groupBy('month_key')->map(function ($group, $monthKey) {
            $byCurrency = $group->groupBy('currency')->map(fn ($c) => round((float) $c->sum('amount'), 2));
            $ratesByCurrency = $group->groupBy('currency')->map(fn ($c) => round((float) $c->avg('exchange_rate_to_base'), 4));

            return [
                'month_key' => $monthKey,
                'count' => $group->count(),
                'by_currency' => $byCurrency,
                'rates_by_currency' => $ratesByCurrency,
                'total_usd' => round((float) $group->sum('amount_usd'), 2),
                'total_base' => round((float) $group->sum('amount_base'), 2),
                'items' => $group,
            ];
        })->values();

        $grandTotalsByCurrency = $transfers->groupBy('currency')
            ->map(fn ($g) => round((float) $g->sum('amount'), 2));

        return [
            'user' => $user,
            'baseCurrency' => $baseCurrency,
            'selectedMonth' => $selectedMonth,
            'allMonths' => $allMonths,
            'transfers' => $transfers,
            'monthlySummary' => $monthlySummary,
            'grandTotalsByCurrency' => $grandTotalsByCurrency,
            'grandTotalUsd' => round((float) $transfers->sum('amount_usd'), 2),
            'grandTotalBase' => round((float) $transfers->sum('amount_base'), 2),
        ];
    }

    protected function getRatesToBase(User $user): array
    {
        $base = strtoupper($user->base_currency ?: 'TRY');
        $rates = [];
        foreach ($user->getActiveCurrenciesList() as $cur) {
            $fx = $this->exchangeRateService->convert(1, $cur, $base);
            $rates[$cur] = round($fx['exchange_rate_to_base'], 4);
        }
        return $rates;
    }
}
