<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ExchangeRateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DebtController extends Controller
{
    public function index(Request $request, ExchangeRateService $fxService): View
    {
        $user = $request->user();
        $filterType = $request->input('type'); // all, lent, borrowed
        $filterStatus = $request->input('status'); // all, open, settled

        $query = Debt::with('wallet')
            ->orderByRaw("CASE WHEN status = 'settled' THEN 1 ELSE 0 END")
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if (in_array($filterType, ['lent', 'borrowed'], true)) {
            $query->where('type', $filterType);
        }

        if ($filterStatus === 'open') {
            $query->whereIn('status', ['open', 'partial']);
        } elseif ($filterStatus === 'settled') {
            $query->where('status', 'settled');
        }

        $debts = $query->get();

        $allOpenDebts = Debt::whereIn('status', ['open', 'partial'])->get();
        $baseCurrency = strtoupper($user->base_currency ?: 'TRY');

        $totalLentBase = 0.0;
        $totalBorrowedBase = 0.0;
        $lentByCurrency = [];
        $borrowedByCurrency = [];

        foreach ($allOpenDebts as $d) {
            $rem = $d->remainingAmount();
            if ($rem <= 0) {
                continue;
            }
            $cur = strtoupper($d->currency);
            $converted = $fxService->convert($rem, $cur, $baseCurrency);

            if ($d->type === 'lent') {
                $totalLentBase += $converted['amount_base'];
                $lentByCurrency[$cur] = ($lentByCurrency[$cur] ?? 0) + $rem;
            } else {
                $totalBorrowedBase += $converted['amount_base'];
                $borrowedByCurrency[$cur] = ($borrowedByCurrency[$cur] ?? 0) + $rem;
            }
        }

        return view('debts.index', [
            'debts' => $debts,
            'wallets' => Wallet::orderByDesc('is_default')->get(),
            'activeCurrencies' => $user->getActiveCurrenciesList(),
            'baseCurrency' => $baseCurrency,
            'totalLentBase' => round($totalLentBase, 2),
            'totalBorrowedBase' => round($totalBorrowedBase, 2),
            'netDebtsBase' => round($totalLentBase - $totalBorrowedBase, 2),
            'lentByCurrency' => $lentByCurrency,
            'borrowedByCurrency' => $borrowedByCurrency,
            'openCount' => $allOpenDebts->count(),
            'filterType' => $filterType,
            'filterStatus' => $filterStatus,
        ]);
    }

    public function store(Request $request, ExchangeRateService $fxService): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:lent,borrowed'],
            'person_name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
            'occurred_at' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'affect_wallet' => ['nullable', 'boolean'],
        ]);

        $currency = strtoupper($validated['currency']);
        $affectWallet = $request->boolean('affect_wallet') && !empty($validated['wallet_id']);

        DB::transaction(function () use ($validated, $currency, $affectWallet, $fxService) {
            $debt = Debt::create([
                'type' => $validated['type'],
                'person_name' => trim($validated['person_name']),
                'amount' => $validated['amount'],
                'paid_amount' => 0,
                'currency' => $currency,
                'wallet_id' => $validated['wallet_id'] ?? null,
                'occurred_at' => $validated['occurred_at'],
                'due_date' => $validated['due_date'] ?? null,
                'status' => 'open',
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($affectWallet && $debt->wallet_id) {
                $wallet = Wallet::lockForUpdate()->findOrFail($debt->wallet_id);
                $conv = $fxService->convert((float) $debt->amount, $currency, $wallet->currency);
                $walletDelta = $conv['amount_base'];

                if ($debt->type === 'lent') {
                    // أنا اللي عطيت -> خصم من المحفظة
                    $wallet->balance = round((float) $wallet->balance - $walletDelta, 2);
                    $txType = 'adjustment';
                    $desc = "سلفة/دين لـ {$debt->person_name}";
                } else {
                    // أنا اللي أخذت -> إضافة للمحفظة
                    $wallet->balance = round((float) $wallet->balance + $walletDelta, 2);
                    $txType = 'deposit';
                    $desc = "دين مستلم من {$debt->person_name}";
                }

                $wallet->save();

                WalletTransaction::create([
                    'user_id' => $wallet->user_id,
                    'wallet_id' => $wallet->id,
                    'type' => $txType,
                    'amount' => $walletDelta,
                    'currency' => $wallet->currency,
                    'balance_after' => $wallet->balance,
                    'exchange_rate_to_usd' => $fxService->getRateToUsd($wallet->currency),
                    'description' => $desc,
                    'occurred_at' => Carbon::now(),
                ]);
            }
        });

        $label = $validated['type'] === 'lent' ? 'دين لك (عطيت)' : 'دين عليك (أخذت)';
        return back()->with('status', "تم تسجيل {$label} مع {$validated['person_name']} بنجاح.");
    }

    public function settle(Request $request, Debt $debt, ExchangeRateService $fxService): RedirectResponse
    {
        if ($debt->status === 'settled') {
            return back()->with('status', 'هذا الدين مسدد بالكامل بالفعل.');
        }

        $remaining = $debt->remainingAmount();
        $validated = $request->validate([
            'pay_amount' => ['nullable', 'numeric', 'min:0.01', 'max:' . $remaining],
            'affect_wallet' => ['nullable', 'boolean'],
        ]);

        $payAmount = isset($validated['pay_amount']) ? (float) $validated['pay_amount'] : $remaining;
        $affectWallet = $request->boolean('affect_wallet') && !empty($debt->wallet_id);

        DB::transaction(function () use ($debt, $payAmount, $affectWallet, $fxService) {
            $newPaid = round((float) $debt->paid_amount + $payAmount, 2);
            $isFullyPaid = $newPaid >= ((float) $debt->amount - 0.001);

            $debt->update([
                'paid_amount' => $isFullyPaid ? $debt->amount : $newPaid,
                'status' => $isFullyPaid ? 'settled' : 'partial',
                'settled_at' => $isFullyPaid ? now() : null,
            ]);

            if ($affectWallet && $debt->wallet_id) {
                $wallet = Wallet::lockForUpdate()->findOrFail($debt->wallet_id);
                $conv = $fxService->convert($payAmount, $debt->currency, $wallet->currency);
                $walletDelta = $conv['amount_base'];

                if ($debt->type === 'lent') {
                    // استرداد دين كنت قد أعطيته -> إضافة للمحفظة
                    $wallet->balance = round((float) $wallet->balance + $walletDelta, 2);
                    $txType = 'deposit';
                    $desc = "تحصيل دين من {$debt->person_name}";
                } else {
                    // سداد دين عليّ -> خصم من المحفظة
                    $wallet->balance = round((float) $wallet->balance - $walletDelta, 2);
                    $txType = 'adjustment';
                    $desc = "سداد دين لـ {$debt->person_name}";
                }

                $wallet->save();

                WalletTransaction::create([
                    'user_id' => $wallet->user_id,
                    'wallet_id' => $wallet->id,
                    'type' => $txType,
                    'amount' => $walletDelta,
                    'currency' => $wallet->currency,
                    'balance_after' => $wallet->balance,
                    'exchange_rate_to_usd' => $fxService->getRateToUsd($wallet->currency),
                    'description' => $desc,
                    'occurred_at' => Carbon::now(),
                ]);
            }
        });

        return back()->with('status', "تم تسجيل سداد {$payAmount} {$debt->currency} مع {$debt->person_name}.");
    }

    public function destroy(Debt $debt): RedirectResponse
    {
        $debt->delete();

        return back()->with('status', 'تم حذف سجل الدين.');
    }
}
