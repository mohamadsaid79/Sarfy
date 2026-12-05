<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function __construct(
        protected ExchangeRateService $exchangeRateService
    ) {}

  public function deposit(
      Wallet $wallet,
      float $amount,
      ?string $description = null,
      ?Carbon $occurredAt = null,
      bool $isUsdSource = false,
      ?float $usdAmount = null
  ): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $description, $occurredAt, $isUsdSource, $usdAmount) {
            $wallet = Wallet::lockForUpdate()->findOrFail($wallet->id);
            $isUsdWallet = strtoupper($wallet->currency) === 'USD';
            $rateToUsd = $isUsdWallet
                ? 1.0
                : $this->exchangeRateService->getRateToUsd($wallet->currency);

            $effectiveIsUsdSource = $isUsdWallet || $isUsdSource;
            $effectiveUsdAmount = null;
            if ($isUsdWallet) {
                $effectiveUsdAmount = $amount;
            } elseif ($effectiveIsUsdSource) {
                $effectiveUsdAmount = ($usdAmount !== null && $usdAmount > 0)
                    ? round($usdAmount, 2)
                    : ($rateToUsd > 0 ? round($amount / $rateToUsd, 2) : null);
            }

            $oldBalance = max(0, (float) $wallet->balance);
            // إذا كان الرصيد القديم صفر، نبدأ بسعر الصرف الحالي مباشرة
            $oldAvgRate = $oldBalance > 0 && $wallet->weighted_avg_rate_to_usd > 0
                ? (float) $wallet->weighted_avg_rate_to_usd
                : $rateToUsd;

            $newBalance = round($oldBalance + $amount, 2);

            if ($isUsdWallet) {
                $wallet->weighted_avg_rate_to_usd = 1.0;
            } elseif ($newBalance > 0) {
                $weightedAvg = (($oldBalance * $oldAvgRate) + ($amount * $rateToUsd)) / ($oldBalance + $amount);
                $wallet->weighted_avg_rate_to_usd = round($weightedAvg, 4);
            }

            $wallet->balance = $newBalance;
            $wallet->save();

            return WalletTransaction::create([
                'user_id' => $wallet->user_id,
                'wallet_id' => $wallet->id,
                'type' => 'deposit',
                'amount' => $amount,
                'currency' => $wallet->currency,
                'balance_after' => $newBalance,
                'exchange_rate_to_usd' => $rateToUsd,
                'is_usd_source' => $effectiveIsUsdSource,
                'usd_amount' => $effectiveUsdAmount,
                'description' => $description ?: 'إيداع رصيد',
                'occurred_at' => $occurredAt ?: Carbon::now(),
            ]);
        });
    }

    public function deductForExpense(Wallet $wallet, Expense $expense): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $expense) {
            $wallet = Wallet::lockForUpdate()->findOrFail($wallet->id);

            // Convert expense amount to wallet currency if they differ
            if (strtoupper($wallet->currency) === strtoupper($expense->currency)) {
                $deductAmount = (float) $expense->amount;
            } else {
                $conversion = $this->exchangeRateService->convert(
                    (float) $expense->amount,
                    $expense->currency,
                    $wallet->currency
                );
                $deductAmount = $conversion['amount_base'];
            }

            $newBalance = round((float) $wallet->balance - $deductAmount, 2);
            $wallet->balance = $newBalance;
            $wallet->save();

            return WalletTransaction::create([
                'user_id' => $wallet->user_id,
                'wallet_id' => $wallet->id,
                'type' => 'expense',
                'amount' => $deductAmount,
                'currency' => $wallet->currency,
                'balance_after' => $newBalance,
                'exchange_rate_to_usd' => $expense->exchange_rate_to_usd,
                'expense_id' => $expense->id,
                'description' => $expense->description ?: 'مصروف',
                'occurred_at' => $expense->spent_at,
            ]);
        });
    }

    public function reverseExpense(Expense $expense): void
    {
        if (!$expense->wallet_id) {
            return;
        }

        DB::transaction(function () use ($expense) {
            $originalTx = WalletTransaction::where('expense_id', $expense->id)
                ->where('type', 'expense')
                ->first();

            $wallet = Wallet::lockForUpdate()->find($expense->wallet_id);
            if (!$wallet) {
                return;
            }

            $refundAmount = $originalTx ? (float) $originalTx->amount : (float) $expense->amount;
            $newBalance = round((float) $wallet->balance + $refundAmount, 2);
            $wallet->balance = $newBalance;
            $wallet->save();

            WalletTransaction::create([
                'user_id' => $wallet->user_id,
                'wallet_id' => $wallet->id,
                'type' => 'adjustment',
                'amount' => $refundAmount,
                'currency' => $wallet->currency,
                'balance_after' => $newBalance,
                'description' => 'استرداد مصروف محذوف: ' . ($expense->description ?: '#' . $expense->id),
                'occurred_at' => Carbon::now(),
            ]);
        });
    }

    /**
     * Currency Exchange / Transfer between two wallets with Weighted Average Rate tracking.
     *
     * @return array{out: WalletTransaction, in: WalletTransaction}
     */
   public function exchange(
        Wallet $fromWallet,
        Wallet $toWallet,
        float $fromAmount,
        float $toAmount,
        ?string $description = null
    ): array {
        return DB::transaction(function () use ($fromWallet, $toWallet, $fromAmount, $toAmount, $description) {
            $fromWallet = Wallet::lockForUpdate()->findOrFail($fromWallet->id);
            $toWallet = Wallet::lockForUpdate()->findOrFail($toWallet->id);

            $fromIsUsd = strtoupper($fromWallet->currency) === 'USD';
            $toIsUsd = strtoupper($toWallet->currency) === 'USD';

            $fromRateToUsd = $fromIsUsd
                ? 1.0
                : (float) ($fromWallet->weighted_avg_rate_to_usd ?: $this->exchangeRateService->getRateToUsd($fromWallet->currency));

            // حساب القيمة بالدولار للمبلغ المحوّل
            $usdTransferred = $fromRateToUsd > 0 ? ($fromAmount / $fromRateToUsd) : 0;

            // حساب سعر الصرف الفعلي للعملة المستلمة مقابل الدولار
            if ($toIsUsd) {
                $impliedToRateToUsd = 1.0;
            } else {
                $impliedToRateToUsd = $usdTransferred > 0
                    ? ($toAmount / $usdTransferred)
                    : $this->exchangeRateService->getRateToUsd($toWallet->currency);
            }

            $fromNewBalance = round((float) $fromWallet->balance - $fromAmount, 2);
            $fromWallet->balance = $fromNewBalance;
            if ($fromNewBalance <= 0 && !$fromIsUsd) {
                $fromWallet->weighted_avg_rate_to_usd = null;
            }
            $fromWallet->save();

            $oldToBalance = max(0, (float) $toWallet->balance);
            $oldToAvgRate = ($oldToBalance > 0 && $toWallet->weighted_avg_rate_to_usd > 0)
                ? (float) $toWallet->weighted_avg_rate_to_usd
                : $impliedToRateToUsd;

            $toNewBalance = round((float) $toWallet->balance + $toAmount, 2);

            if ($toIsUsd) {
                $toWallet->weighted_avg_rate_to_usd = 1.0;
            } elseif (($oldToBalance + $toAmount) > 0) {
                $newWeightedAvg = (($oldToBalance * $oldToAvgRate) + ($toAmount * $impliedToRateToUsd)) / ($oldToBalance + $toAmount);
                $toWallet->weighted_avg_rate_to_usd = round($newWeightedAvg, 4);
            }

            $toWallet->balance = $toNewBalance;
            $toWallet->save();

            $now = Carbon::now();
            $note = $description ?: "تحويل صرافة من {$fromWallet->name} إلى {$toWallet->name}";

            $outTx = WalletTransaction::create([
                'user_id' => $fromWallet->user_id,
                'wallet_id' => $fromWallet->id,
                'type' => 'transfer_out',
                'amount' => $fromAmount,
                'currency' => $fromWallet->currency,
                'balance_after' => $fromNewBalance,
                'exchange_rate_to_usd' => round($fromRateToUsd, 4),
                'is_usd_source' => $fromIsUsd,
                'usd_amount' => $fromIsUsd ? $fromAmount : round($usdTransferred, 2),
                'related_wallet_id' => $toWallet->id,
                'description' => $note,
                'occurred_at' => $now,
            ]);

            $inTx = WalletTransaction::create([
                'user_id' => $toWallet->user_id,
                'wallet_id' => $toWallet->id,
                'type' => 'transfer_in',
                'amount' => $toAmount,
                'currency' => $toWallet->currency,
                'balance_after' => $toNewBalance,
                'exchange_rate_to_usd' => round($impliedToRateToUsd, 4),
                'is_usd_source' => $fromIsUsd,
                'usd_amount' => $fromIsUsd ? $fromAmount : round($usdTransferred, 2),
                'related_wallet_id' => $fromWallet->id,
                'description' => $note,
                'occurred_at' => $now,
            ]);

            return ['out' => $outTx, 'in' => $inTx];
        });
    }
}
