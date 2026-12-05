<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">الإعدادات والربط مع تلجرام</h2>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Currency, Timezone & Budget -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="font-bold text-base mb-4">إعدادات العملات والميزانية</h3>
            <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">العملة الأساسية للتقارير</label>
                    <select name="base_currency" class="w-full rounded-xl border-slate-300 text-sm">
                        @foreach($currencies as $code => $label)
                            <option value="{{ $code }}" @selected($user->base_currency === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">
                        العملات النشطة (تظهر في أزرار البوت)
                        @if(!$user->isPro()) <span class="text-amber-600">(بحد أقصى عملتين في الباقة المجانية)</span> @endif
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-1">
                        @php $active = $user->getActiveCurrenciesList(); @endphp
                        @foreach($currencies as $code => $label)
                            <label class="flex items-center gap-2 p-2 rounded-xl border border-slate-200 text-xs font-semibold cursor-pointer">
                                <input type="checkbox" name="active_currencies[]" value="{{ $code }}" @checked(in_array($code, $active)) class="rounded text-indigo-600">
                                <span>{{ $code }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">المنطقة الزمنية (Timezone)</label>
                    <select name="timezone" class="w-full rounded-xl border-slate-300 text-sm">
                        @foreach($timezones as $tz => $label)
                            <option value="{{ $tz }}" @selected($user->timezone === $tz)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">سقف الميزانية الشهرية ({{ $user->base_currency }}) — للتنبيه عند 75%</label>
                    <input type="number" step="0.01" name="monthly_budget" value="{{ $user->monthly_budget }}" placeholder="15000" class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">
                        حفظ الإعدادات
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('settings.update-rates') }}" class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
                @csrf
                <span class="text-xs text-slate-500">تحديث أسعار الصرف من الإنترنت يدوياً</span>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                    🔄 تحديث أسعار الصرف الآن
                </button>
            </form>
        </div>

        <!-- Telegram Integration & SaaS Plan -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <h3 class="font-bold text-base mb-3">ربط بوت تلجرام @ {{ config('services.telegram.bot_username', 'SarfyBot') }}</h3>
                @if($user->telegram_chat_id)
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800 mb-4">
                        ✅ حسابك مربوط بنجاح (Chat ID: <strong>{{ $user->telegram_chat_id }}</strong>)
                    </div>
                    <form method="POST" action="{{ route('settings.telegram-unlink') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold">إلغاء الربط</button>
                    </form>
                @else
                    <p class="text-sm text-slate-600 mb-4">ولّد رابط ربط مؤقت ثم افتحه في تلجرام واضغط <strong>Start</strong> لربط حسابك فوراً.</p>
                    @if($deepLink)
                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 mb-4 break-all">
                            <a href="{{ $deepLink }}" target="_blank" class="text-sm font-bold text-indigo-700 hover:underline">{{ $deepLink }}</a>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('settings.telegram-link') }}">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold">
                            توليد رابط ربط تلجرام
                        </button>
                    </form>
                @endif
            </div>

            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-bold text-base">باقة الاشتراك الحالية</h3>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $user->isPro() ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                        {{ $user->isPro() ? 'PRO' : 'FREE' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mb-4">
                    {{ $user->isPro() ? 'أنت تستمتع بجميع المميزات غير المحدودة: عملات ومحافظ غير محدودة، تصدير كل الشهور، ونسخ احتياطي أسبوعي.' : 'الباقة المجانية: حتى 60 مصروفاً/شهر، عملتين نشطتين، محفظة واحدة.' }}
                </p>
                <form method="POST" action="{{ route('settings.toggle-plan') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">
                        {{ $user->isPro() ? 'التبديل إلى Free (تجريبي)' : 'ترقية إلى Pro (تجريبي)' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
