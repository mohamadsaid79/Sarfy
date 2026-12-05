<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExchangeRateService
{
    public const CACHE_KEY = 'exchange_rates.usd_map';

    /**
     * Fallback rates if the database has not been seeded/fetched yet.
     */
    public const FALLBACK_RATES = [
        'USD' => 1.0,
        'TRY' => 50.774708,
        'EGP' => 54.821488,
        'SAR' => 3.75,
        'AED' => 3.6725,
        'EUR' => 0.95,
        'GBP' => 0.79,
        'KWD' => 0.307,
        'QAR' => 3.64,
        'JOD' => 0.709,
    ];

    public const POPULAR_CURRENCIES = [
        'TRY' => 'الليرة التركية (TRY)',
        'EGP' => 'الجنيه المصري (EGP)',
        'USD' => 'الدولار الأمريكي (USD)',
        'SAR' => 'الريال السعودي (SAR)',
        'AED' => 'الدرهم الإماراتي (AED)',
        'EUR' => 'اليورو (EUR)',
        'GBP' => 'الجنيه الإسترليني (GBP)',
        'KWD' => 'الدينار الكويتي (KWD)',
        'QAR' => 'الريال القطري (QAR)',
        'JOD' => 'الدينار الأردني (JOD)',
    ];

    public function fetchAndStoreRates(): int
    {
        $url = config('services.exchange_rate.url', 'https://open.er-api.com/v6/latest/USD');

        try {
            $response = Http::withOptions([
                'verify' => !app()->isLocal(),
            ])->timeout(15)->get($url);

            if (!$response->successful()) {
                Log::warning('ExchangeRate API request failed', ['status' => $response->status()]);
                return 0;
            }

            $data = $response->json();
            $rates = $data['rates'] ?? [];

            if (empty($rates) || !is_array($rates)) {
                return 0;
            }

            $now = Carbon::now();
            $count = 0;

            foreach ($rates as $currency => $rate) {
                if (!is_string($currency) || strlen($currency) !== 3 || !is_numeric($rate) || $rate <= 0) {
                    continue;
                }

                ExchangeRate::updateOrCreate(
                    ['currency' => strtoupper($currency)],
                    [
                        'rate_to_usd' => (float) $rate,
                        'fetched_at' => $now,
                    ]
                );
                $count++;
            }

            Cache::forget(self::CACHE_KEY);

            return $count;
        } catch (\Throwable $e) {
            Log::error('ExchangeRate API error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getAllRates(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(6), function () {
            $latestFetch = ExchangeRate::max('fetched_at');

            if (!$latestFetch || Carbon::parse($latestFetch)->lt(now()->subHours(6))) {
                $this->fetchAndStoreRates();
            }

            $dbRates = ExchangeRate::query()
                ->pluck('rate_to_usd', 'currency')
                ->map(fn ($v) => (float) $v)
                ->toArray();

            return array_merge(self::FALLBACK_RATES, $dbRates);
        });
    }

    public function getRateToUsd(string $currency): float
    {
        $currency = strtoupper(trim($currency));
        if ($currency === 'USD') {
            return 1.0;
        }

        $rates = $this->getAllRates();

        return (float) ($rates[$currency] ?? 1.0);
    }

    /**
     * Convert an amount from $from currency to $to (base) currency via USD.
     *
     * @return array{exchange_rate_to_usd: float, amount_usd: float, exchange_rate_to_base: float, amount_base: float}
     */
    public function convert(float $amount, string $from, string $to, ?float $manualRateToBase = null): array
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        $rateFromUsd = $this->getRateToUsd($from);
        $rateToUsd = $this->getRateToUsd($to);

        $amountUsd = $rateFromUsd > 0 ? round($amount / $rateFromUsd, 4) : 0.0;

        if ($manualRateToBase !== null && $manualRateToBase > 0) {
            $rateToBase = $manualRateToBase;
            $amountBase = round($amount * $rateToBase, 2);
        } elseif ($from === $to) {
            $rateToBase = 1.0;
            $amountBase = round($amount, 2);
        } else {
            $rateToBase = $rateFromUsd > 0 ? round($rateToUsd / $rateFromUsd, 8) : 1.0;
            $amountBase = round($amount * $rateToBase, 2);
        }

        return [
            'exchange_rate_to_usd' => round($rateFromUsd, 8),
            'amount_usd' => $amountUsd,
            'exchange_rate_to_base' => round($rateToBase, 8),
            'amount_base' => $amountBase,
        ];
    }
}