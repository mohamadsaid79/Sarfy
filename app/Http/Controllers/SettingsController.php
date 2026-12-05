<?php

namespace App\Http\Controllers;

use App\Services\ExchangeRateService;
use App\Services\PlanLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request, ExchangeRateService $fxService): View
    {
        $user = $request->user();
        $botUsername = config('services.telegram.bot_username', 'SarfyBot');

        $deepLink = null;
        if ($user->telegram_link_token && $user->telegram_link_expires_at?->isFuture()) {
            $deepLink = "https://t.me/{$botUsername}?start={$user->telegram_link_token}";
        }

        return view('settings.index', [
            'user' => $user,
            'currencies' => ExchangeRateService::POPULAR_CURRENCIES,
            'allRates' => $fxService->getAllRates(),
            'deepLink' => $deepLink,
            'timezones' => [
                'Europe/Istanbul' => 'إسطنبول (UTC+3)',
                'Africa/Cairo' => 'القاهرة (UTC+2)',
                'Asia/Riyadh' => 'الرياض (UTC+3)',
                'Asia/Dubai' => 'دبي (UTC+4)',
                'Europe/London' => 'لندن (UTC+0/+1)',
                'UTC' => 'التوقيت العالمي (UTC)',
            ],
        ]);
    }

    public function update(Request $request, PlanLimitService $planLimitService): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'base_currency' => ['required', 'string', 'size:3'],
            'active_currencies' => ['required', 'array', 'min:1'],
            'active_currencies.*' => ['string', 'size:3'],
            'timezone' => ['required', 'string', 'max:64'],
            'monthly_budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        $activeCurrencies = array_values(array_unique(array_map('strtoupper', $validated['active_currencies'])));
        $maxCurrencies = $planLimitService->maxActiveCurrencies($user);

        if ($maxCurrencies !== null && count($activeCurrencies) > $maxCurrencies) {
            return back()->withErrors([
                'active_currencies' => "الباقة المجانية تسمح بحد أقصى {$maxCurrencies} عملات نشطة فقط. قم بالترقية إلى Pro.",
            ]);
        }

        $user->update([
            'base_currency' => strtoupper($validated['base_currency']),
            'active_currencies' => $activeCurrencies,
            'timezone' => $validated['timezone'],
            'monthly_budget' => $validated['monthly_budget'] ?: null,
        ]);

        return back()->with('status', 'تم حفظ إعدادات الحساب والعملات بنجاح.');
    }

    public function generateTelegramLink(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill([
            'telegram_link_token' => Str::random(32),
            'telegram_link_expires_at' => now()->addMinutes(15),
        ])->save();

        return back()->with('status', 'تم توليد رابط ربط تلجرام (صالح لمدة 15 دقيقة).');
    }

    public function unlinkTelegram(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'telegram_chat_id' => null,
            'telegram_username' => null,
            'telegram_link_token' => null,
            'telegram_link_expires_at' => null,
        ])->save();

        return back()->with('status', 'تم إلغاء ربط حساب تلجرام.');
    }

    public function togglePlan(Request $request): RedirectResponse
    {
        $user = $request->user();
        $newPlan = $user->isPro() ? 'free' : 'pro';
        $user->forceFill(['plan' => $newPlan])->save();

        return back()->with('status', $newPlan === 'pro' ? 'تم الترقية إلى باقة Pro بنجاح!' : 'تم التبديل إلى الباقة المجانية.');
    }

    public function updateRates(ExchangeRateService $fxService): RedirectResponse
    {
        $count = $fxService->fetchAndStoreRates();

        return back()->with('status', "تم تحديث أسعار الصرف ({$count} عملة) بنجاح.");
    }
}
