<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-extrabold text-xl text-slate-900">لوحة التحكم </h2>
            <p class="text-xs text-slate-500 mt-0.5">ملخص شهر {{ $now->format('Y-m') }} بتوقيت {{ $user->timezone }}</p>
        </div>
        @if ($remainingFreeExpenses !== null)
            <div class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200">
                المتبقي في الباقة المجانية: {{ $remainingFreeExpenses }} مصروف هذا الشهر
            </div>
        @endif
    </x-slot>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">إجمالي مصاريف الشهر</div>
            <div class="mt-2 text-2xl font-extrabold text-slate-900">
                {{ number_format($totalSpentBase, 2) }} <span
                    class="text-sm font-bold text-indigo-600">{{ $user->base_currency }}</span>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($byCurrency as $cur => $sum)
                    <span class="text-xs px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
                        {{ number_format($sum, 2) }} {{ $cur }}
                    </span>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">إجمالي أرصدة المحافظ </div>
            <div class="mt-2 text-2xl font-extrabold text-emerald-600">
                {{ number_format($totalWalletBalanceBase, 2) }} <span
                    class="text-sm font-bold">{{ $user->base_currency }}</span>
            </div>
            @inject('fxService', 'App\Services\ExchangeRateService')
            <div class="mt-2 text-xs text-slate-500">
                سعر الصرف الان: {{ number_format($fxService->getRateToUsd($user->base_currency), 2) }}
                {{ $user->base_currency }}
            </div>

            <div class="mt-2 text-xs text-slate-500">
                عدد المحافظ النشطة: {{ $wallets->count() }}
            </div>

        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">معدل استهلاك الميزانية</div>
            @if ($burnPct !== null)
                <div class="mt-2 text-2xl font-extrabold {{ $burnPct >= 75 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $burnPct }}%
                </div>
                <div class="mt-2 w-full bg-slate-100 rounded-full h-2">
                    <div class="h-2 rounded-full {{ $burnPct >= 75 ? 'bg-rose-500' : 'bg-indigo-600' }}"
                        style="width: {{ min(100, $burnPct) }}%"></div>
                </div>
                <div class="mt-1.5 text-xs text-slate-500">
                    الحد اليومي الآمن: <strong>{{ number_format($safeDaily, 2) }} {{ $user->base_currency }}</strong>
                </div>
            @else
                <div class="mt-2 text-sm text-slate-500">لم يتم تحديد سقف ميزانية بعد.</div>
                <a href="{{ route('settings.index') }}"
                    class="mt-2 inline-block text-xs font-bold text-indigo-600 hover:underline">تحديد الميزانية ←</a>
            @endif
        </div>
        @php
            $mainWallet = $wallets->firstWhere('is_default', true) ?? $wallets->first();
        @endphp
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 mb-2">المحفظة الرئيسية</div>

            @if ($mainWallet)
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-bold text-sm text-slate-800">
                            {{ $mainWallet->name }}
                            @if ($mainWallet->is_default)
                                <span class="text-xs text-amber-500">★</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">
                            {{ $mainWallet->type === 'bank' ? 'حساب بنكي' : ($mainWallet->type === 'ewallet' ? 'محفظة إلكترونية' : 'كاش') }}
                        </div>
                    </div>
                    <div
                        class="text-left font-extrabold text-sm {{ (float) $mainWallet->balance < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ number_format((float) $mainWallet->balance, 2) }} {{ $mainWallet->currency }}
                    </div>
                </div>
            @else
                <p class="text-sm text-slate-500">لا توجد محفظة رئيسية.</p>
            @endif
        </div>
    </div>

    <!-- Secondary Overview Cards: Debts, Recurring, Family Transfers, Savings -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('debts.index') }}"
            class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm hover:border-indigo-300 transition block">
            <div class="text-xs font-semibold text-slate-500">الديون المفتوحة</div>
            <div class="mt-1.5 flex items-center justify-between text-xs">
                <span class="font-bold text-emerald-600">لك: {{ number_format($totalLentBase, 2) }}
                    {{ $user->base_currency }}</span>
                <span class="font-bold text-rose-600">عليك: {{ number_format($totalBorrowedBase, 2) }}
                    {{ $user->base_currency }}</span>
            </div>
        </a>
        <a href="{{ route('recurring.index') }}"
            class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm hover:border-indigo-300 transition block">
            <div class="text-xs font-semibold text-slate-500">فواتير مستحقة خلال 7 أيام</div>
            <div
                class="mt-1.5 text-lg font-extrabold {{ $dueRecurringCount > 0 ? 'text-amber-600' : 'text-slate-800' }}">
                {{ $dueRecurringCount }} فاتورة
            </div>
        </a>
        <a href="{{ route('family-transfers.index') }}"
            class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm hover:border-indigo-300 transition block">
            <div class="text-xs font-semibold text-slate-500">حوالات الأهل ({{ $now->format('Y-m') }})</div>
            <div class="mt-1.5 text-lg font-extrabold text-sky-600">
                {{ number_format($familyMonthBase, 2) }} {{ $user->base_currency }}
            </div>
        </a>
        <a href="{{ route('savings.index') }}"
            class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm hover:border-indigo-300 transition block">
            <div class="text-xs font-semibold text-slate-500">أهداف الادخار النشطة</div>
            <div class="mt-1.5 text-lg font-extrabold text-indigo-600">
                {{ $activeSavingsCount }} هدف نشط
            </div>
        </a>
    </div>

    <!-- Quick Add Expense + Wallets Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="font-bold text-base text-slate-900 mb-4">تسجيل مصروف سريع</h3>
            <form method="POST" action="{{ route('expenses.store') }}"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ</label>
                    <input type="number" step="0.01" name="amount" required placeholder="250"
                        class="w-full rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                    <select name="currency"
                        class="w-full rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        @foreach ($activeCurrencies as $cur)
                            <option value="{{ $cur }}" @selected($cur === $user->base_currency)>{{ $cur }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">التصنيف</label>
                    <select name="category_id"
                        class="w-full rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">المحفظة</label>
                    <select name="wallet_id"
                        class="w-full rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        @foreach ($wallets as $wallet)
                            <option value="{{ $wallet->id }}" @selected($wallet->is_default)>{{ $wallet->name }}
                                ({{ $wallet->currency }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">الوصف</label>
                    <input type="text" name="description" placeholder="غداء / مواصلات..."
                        class="w-full rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="sm:col-span-2 lg:col-span-5 flex justify-end mt-1">
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
                        + حفظ وخصم من الرصيد
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-base text-slate-900">أرصدة المحافظ</h3>
                <a href="{{ route('wallets.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">إدارة
                    وإيداع ←</a>
            </div>
            <div class="space-y-3">
                @forelse($wallets as $wallet)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div>
                            <div class="font-bold text-sm text-slate-800">
                                {{ $wallet->name }}
                                @if ($wallet->is_default)
                                    <span class="text-xs text-amber-500">★</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $wallet->type === 'bank' ? 'حساب بنكي' : ($wallet->type === 'ewallet' ? 'محفظة إلكترونية' : 'كاش') }}
                            </div>
                        </div>
                        <div
                            class="text-left font-extrabold text-sm {{ (float) $wallet->balance < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ number_format((float) $wallet->balance, 2) }} {{ $wallet->currency }}
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">لا توجد محافظ.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Charts: FX Impact & Category Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <div class="mb-4">
                <h3 class="font-bold text-base text-slate-900">تحليل تأثير سعر الصرف (FX Impact) — آخر 6 شهور</h3>
                <p class="text-xs text-slate-500">مقارنة التكلفة التاريخية لحظة الدفع مقابل إعادة التقييم بسعر الصرف
                    اليوم ({{ $user->base_currency }})</p>
            </div>
            <div class="h-64">
                <canvas id="fxImpactChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="font-bold text-base text-slate-900 mb-4">توزيع المصاريف حسب التصنيف</h3>
            <div class="h-64 flex items-center justify-center">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Expenses -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-base text-slate-900">أحدث المصاريف</h3>
            <a href="{{ route('expenses.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">عرض
                الكل ←</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">التصنيف</th>
                        <th class="py-2.5 px-3">الوصف</th>
                        <th class="py-2.5 px-3">المحفظة</th>
                        <th class="py-2.5 px-3">المبلغ الأصلي</th>
                        <th class="py-2.5 px-3">المعادل ({{ $user->base_currency }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($monthlyExpenses as $expense)
                        <tr>
                            <td class="py-3 px-3 text-slate-500">
                                {{ $expense->spent_at->timezone($user->timezone)->format('Y-m-d H:i') }}</td>
                            <td class="py-3 px-3 font-semibold">{{ $expense->category?->icon }}
                                {{ $expense->category?->name ?? 'أخرى' }}</td>
                            <td class="py-3 px-3 text-slate-700">{{ $expense->description ?: '-' }}</td>
                            <td class="py-3 px-3 text-slate-500">{{ $expense->wallet?->name ?? '-' }}</td>
                            <td class="py-3 px-3 font-bold">{{ number_format((float) $expense->amount, 2) }}
                                {{ $expense->currency }}</td>
                            <td class="py-3 px-3 font-bold text-indigo-600">
                                {{ number_format((float) $expense->amount_base, 2) }} {{ $expense->base_currency }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">مفيش مصاريف مسجله الشهر ده
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const fxCtx = document.getElementById('fxImpactChart');
            if (fxCtx) {
                new Chart(fxCtx, {
                    type: 'bar',
                    data: {
                        labels: @json($fxLabels),
                        datasets: [{
                                label: 'التكلفة التاريخية ({{ $user->base_currency }})',
                                data: @json($fxHistoricalSeries),
                                backgroundColor: '#4f46e5',
                                borderRadius: 6,
                            },
                            {
                                label: 'القيمة بسعر الصرف اليوم ({{ $user->base_currency }})',
                                data: @json($fxCurrentRevalSeries),
                                backgroundColor: '#f59e0b',
                                borderRadius: 6,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }

            const catCtx = document.getElementById('categoryChart');
            if (catCtx) {
                new Chart(catCtx, {
                    type: 'doughnut',
                    data: {
                        labels: @json($categoryChart->keys()->values()),
                        datasets: [{
                            data: @json($categoryChart->values()),
                            backgroundColor: ['#4f46e5', '#f97316', '#10b981', '#ec4899', '#3b82f6',
                                '#eab308', '#64748b'
                            ],
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
