<?php

namespace App\Http\Controllers;

use App\Models\SavingsGoal;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ExchangeRateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SavingsGoalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $goals = SavingsGoal::with('wallet')
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderByDesc('id')
            ->get();

        return view('savings.index', [
            'goals' => $goals,
            'wallets' => Wallet::orderByDesc('is_default')->get(),
            'activeCurrencies' => $user->getActiveCurrenciesList(),
            'baseCurrency' => strtoupper($user->base_currency ?: 'TRY'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
            'target_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        SavingsGoal::create([
            'title' => trim($validated['title']),
            'target_amount' => $validated['target_amount'],
            'saved_amount' => 0,
            'currency' => strtoupper($validated['currency']),
            'wallet_id' => $validated['wallet_id'] ?? null,
            'target_date' => $validated['target_date'] ?? null,
            'status' => 'active',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('status', 'تم إنشاء هدف الادخار بنجاح.');
    }

    public function contribute(Request $request, SavingsGoal $savingsGoal, ExchangeRateService $fxService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'deduct_from_wallet' => ['nullable', 'boolean'],
        ]);

        $amount = (float) $validated['amount'];
        $deduct = $request->boolean('deduct_from_wallet') && !empty($savingsGoal->wallet_id);

        DB::transaction(function () use ($savingsGoal, $amount, $deduct, $fxService) {
            $newSaved = round((float) $savingsGoal->saved_amount + $amount, 2);
            $isCompleted = $newSaved >= (float) $savingsGoal->target_amount;

            $savingsGoal->update([
                'saved_amount' => $newSaved,
                'status' => $isCompleted ? 'completed' : 'active',
            ]);

            if ($deduct && $savingsGoal->wallet_id) {
                $wallet = Wallet::lockForUpdate()->findOrFail($savingsGoal->wallet_id);
                $conv = $fxService->convert($amount, $savingsGoal->currency, $wallet->currency);
                $wallet->balance = round((float) $wallet->balance - $conv['amount_base'], 2);
                $wallet->save();

                WalletTransaction::create([
                    'user_id' => $wallet->user_id,
                    'wallet_id' => $wallet->id,
                    'type' => 'adjustment',
                    'amount' => $conv['amount_base'],
                    'currency' => $wallet->currency,
                    'balance_after' => $wallet->balance,
                    'exchange_rate_to_usd' => $fxService->getRateToUsd($wallet->currency),
                    'description' => "تحويل لهدف ادخار: {$savingsGoal->title}",
                    'occurred_at' => Carbon::now(),
                ]);
            }
        });

        return back()->with('status', "تم إضافة {$amount} {$savingsGoal->currency} إلى هدف ({$savingsGoal->title}).");
    }

    public function destroy(SavingsGoal $savingsGoal): RedirectResponse
    {
        $savingsGoal->delete();

        return back()->with('status', 'تم حذف هدف الادخار.');
    }
}
