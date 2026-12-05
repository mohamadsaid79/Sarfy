<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ExchangeRateService;
use App\Services\PlanLimitService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request, ExchangeRateService $fxService): View
    {
        $user = $request->user();
        $wallets = Wallet::orderByDesc('is_default')->orderBy('id')->get();
        $transactions = WalletTransaction::with(['wallet', 'relatedWallet'])
            ->orderByDesc('occurred_at')
            ->paginate(20);

        return view('wallets.index', [
            'wallets' => $wallets,
            'transactions' => $transactions,
            'currencies' => ExchangeRateService::POPULAR_CURRENCIES,
            'user' => $user,
        ]);
    }

    public function store(Request $request, PlanLimitService $planLimitService, WalletService $walletService): RedirectResponse
    {
        $user = $request->user();

        if (!$planLimitService->canAddWallet($user)) {
            return back()->withErrors(['wallet' => 'الباقة المجانية تسمح بمحفظة واحدة فقط. قم بالترقية إلى Pro لإضافة محافظ متعددة.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,bank,ewallet'],
            'currency' => ['required', 'string', 'size:3'],
            'initial_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $wallet = Wallet::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'currency' => strtoupper($validated['currency']),
            'balance' => 0,
            'is_default' => Wallet::count() === 0,
        ]);

        if (!empty($validated['initial_balance']) && (float) $validated['initial_balance'] > 0) {
            $walletService->deposit($wallet, (float) $validated['initial_balance'], 'رصيد افتتاحي');
        }

        return back()->with('status', 'تم إنشاء المحفظة بنجاح.');
    }

    public function deposit(Request $request, Wallet $wallet, WalletService $walletService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_usd_source' => ['nullable', 'boolean'],
            'usd_amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $walletService->deposit(
            $wallet,
            (float) $validated['amount'],
            $validated['description'] ?: 'إيداع رصيد',
            null,
            $request->boolean('is_usd_source'),
            isset($validated['usd_amount']) ? (float) $validated['usd_amount'] : null
        );

        return back()->with('status', 'تم إضافة الرصيد إلى المحفظة بنجاح.');
    }

    public function exchange(Request $request, WalletService $walletService): RedirectResponse
    {
        $validated = $request->validate([
            'from_wallet_id' => ['required', 'exists:wallets,id'],
            'to_wallet_id' => ['required', 'exists:wallets,id', 'different:from_wallet_id'],
            'from_amount' => ['required', 'numeric', 'min:0.01'],
            'to_amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $fromWallet = Wallet::findOrFail($validated['from_wallet_id']);
        $toWallet = Wallet::findOrFail($validated['to_wallet_id']);

        $walletService->exchange(
            $fromWallet,
            $toWallet,
            (float) $validated['from_amount'],
            (float) $validated['to_amount'],
            $validated['description']
        );

        return back()->with('status', 'تم تسجيل عملية الصرافة وتحديث متوسط سعر الصرف الفعلي.');
    }

    public function setDefault(Wallet $wallet): RedirectResponse
    {
        Wallet::query()->update(['is_default' => false]);
        $wallet->update(['is_default' => true]);

        return back()->with('status', "تم تعيين {$wallet->name} كمحفظة افتراضية.");
    }

    public function destroyTransaction(WalletTransaction $transaction): RedirectResponse
    {
        if (!in_array($transaction->type, ['deposit', 'adjustment'], true)) {
            return back()->withErrors(['transaction' => 'يمكن حذف حركات الإيداع والتسوية فقط من هنا.']);
        }

        DB::transaction(function () use ($transaction) {
            $wallet = Wallet::lockForUpdate()->find($transaction->wallet_id);
            if ($wallet) {
                $wallet->balance = round((float) $wallet->balance - (float) $transaction->amount, 2);
                $wallet->save();
            }
            $transaction->delete();
        });

        return back()->with('status', 'تم حذف الحركة وتحديث رصيد المحفظة بنجاح.');
    }
}
