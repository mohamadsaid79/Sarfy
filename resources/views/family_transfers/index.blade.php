<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">حوالات الأهل وسعر الصرف الشهري</h2>
        <span class="text-xs text-slate-500">تسجيل المبالغ المستلمة من الأهل مع سعر الصرف المسجل في كل شهر وتقارير متعددة
            العملات</span>
    </x-slot>

    <!-- Grand Summary (All Months / Multi-Currency) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">الإجمالي بالعملات المتعددة ({{ $transfers->count() }}
                حوالة)</div>
            <div class="mt-2 flex flex-wrap gap-2">
                @forelse($grandTotalsByCurrency as $cur => $sum)
                    <span class="px-2.5 py-1 rounded-xl bg-indigo-50 text-indigo-700 font-extrabold text-sm">
                        {{ number_format((float) $sum, 2) }} {{ $cur }}
                    </span>
                @empty
                    <span class="text-lg font-extrabold text-slate-400">0.00</span>
                @endforelse
            </div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">المعادل الإجمالي بالدولار (USD)</div>
            <div class="mt-2 text-2xl font-extrabold text-sky-600">${{ number_format((float) $grandTotalUsd, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">السعر التقريبي بي العمله الاساسيه ({{ $baseCurrency }})
            </div>
            <div class="mt-2 text-2xl font-extrabold text-emerald-600">{{ number_format((float) $grandTotalBase, 2) }}
                {{ $baseCurrency }}</div>
        </div>
    </div>

    <!-- Add Family Transfer Form -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6">
        <h3 class="font-bold text-base mb-4">تسجيل مبلغ مستلم من الأهل</h3>
        <form method="POST" action="{{ route('family-transfers.store') }}" enctype="multipart/form-data"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" x-data="{
                rates: @js($currentRates),
                currency: '{{ $activeCurrencies[0] ?? $baseCurrency }}',
                rate: '{{ $currentRates[$activeCurrencies[0] ?? $baseCurrency] ?? 1 }}'
            }">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المرسل</label>
                <input type="text" name="sender_name" required placeholder="الاهل"
                    class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ المستلم</label>
                <input type="number" step="0.01" name="amount" required placeholder="500"
                    class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                <select name="currency" x-model="currency" @change="rate = rates[currency] ?? ''"
                    class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach ($activeCurrencies as $cur)
                        <option value="{{ $cur }}">{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">سعر الصرف المسجل لهذا الشهر (مقابل
                    {{ $baseCurrency }})</label>
                <input type="number" step="0.000001" name="exchange_rate_to_base" x-model="rate" placeholder="تلقائي"
                    class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">تاريخ الاستلام</label>
                <input type="date" name="received_at" required value="{{ now()->format('Y-m-d') }}"
                    class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">إيداع في محفظة (اختياري)</label>
                <select name="wallet_id" class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="">تسجيل فقط بدون إيداع</option>
                    @foreach ($wallets as $w)
                        <option value="{{ $w->id }}">{{ $w->name }} ({{ $w->currency }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">ملاحظات</label>
                <input type="text" name="notes" placeholder="حوالة بنكية / ويسترن يونيون / مصروف الشهر"
                    class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">صورة إثبات التحويل (اختياري)</label>
                <input type="file" name="proof_image" accept="image/*"
                    class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-semibold">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-3 mt-1">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="deposit_to_wallet" value="1"
                        class="rounded border-slate-300 text-indigo-600">
                    إضافة المبلغ تلقائياً إلى رصيد المحفظة المختارة
                </label>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">+ حفظ
                    الحوالة</button>
            </div>
        </form>
    </div>

    <!-- Filter & Report Export Bar -->
    <div
        class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm mb-6 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('family-transfers.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">تصفية حسب الشهر</label>
                <select name="month" class="rounded-xl border-slate-300 text-sm">
                    <option value="">كل الشهور</option>
                    @foreach ($allMonths as $m)
                        <option value="{{ $m }}" @selected($selectedMonth === $m)>{{ $m }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">عرض</button>
        </form>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('family-transfers.export-csv', ['month' => $selectedMonth]) }}"
                class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                ⬇ تصدير تقرير CSV
            </a>
            <a href="{{ route('family-transfers.report', ['month' => $selectedMonth]) }}" target="_blank"
                class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">
                🖨 طباعة / PDF تقرير كل الشهور
            </a>
        </div>
    </div>

    <!-- Monthly Breakdown Across All Months -->
    @if ($monthlySummary->isNotEmpty())
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6">
            <h3 class="font-extrabold text-base text-slate-900 mb-4">📅 ملخص كل الشهور (الإجمالي بعملات متعددة وأسعار
                الصرف المسجلة)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-right">
                    <thead class="text-xs text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">الشهر</th>
                            <th class="py-2.5 px-3">عدد الحوالات</th>
                            <th class="py-2.5 px-3">الإجمالي بالعملات المستلمة</th>
                            <th class="py-2.5 px-3">متوسط سعر الصرف المسجل</th>
                            <th class="py-2.5 px-3">الإجمالي بالدولار</th>
                            <th class="py-2.5 px-3">الإجمالي بـ {{ $baseCurrency }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($monthlySummary as $ms)
                            <tr>
                                <td class="py-3 px-3 font-extrabold text-slate-900">{{ $ms['month_key'] }}</td>
                                <td class="py-3 px-3">{{ $ms['count'] }}</td>
                                <td class="py-3 px-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($ms['by_currency'] as $cur => $sum)
                                            <span
                                                class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-800 font-bold text-xs">
                                                {{ number_format((float) $sum, 2) }} {{ $cur }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-600">
                                    @foreach ($ms['rates_by_currency'] as $cur => $rate)
                                        <span class="inline-block ml-2">1 {{ $cur }} =
                                            {{ number_format((float) $rate, 4) }} {{ $baseCurrency }}</span>
                                    @endforeach
                                </td>
                                <td class="py-3 px-3 font-bold text-sky-700">
                                    ${{ number_format((float) $ms['total_usd'], 2) }}</td>
                                <td class="py-3 px-3 font-extrabold text-emerald-700">
                                    {{ number_format((float) $ms['total_base'], 2) }} {{ $baseCurrency }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Detailed Transfers Table -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
        <h3 class="font-extrabold text-base text-slate-900 mb-4">📋 سجل الحوالات التفصيلي</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">الشهر / التاريخ</th>
                        <th class="py-2.5 px-3">المرسل</th>
                        <th class="py-2.5 px-3">المبلغ</th>
                        <th class="py-2.5 px-3">سعر الصرف المسجل</th>
                        <th class="py-2.5 px-3">بالدولار</th>
                        <th class="py-2.5 px-3">بـ {{ $baseCurrency }}</th>
                        <th class="py-2.5 px-3">ملاحظات</th>
                        <th class="py-2.5 px-3">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transfers as $t)
                        <tr>
                            <td class="py-3 px-3">
                                <span class="font-bold text-slate-800">{{ $t->month_key }}</span>
                                <span
                                    class="block text-xs text-slate-500">{{ $t->received_at->format('Y-m-d') }}</span>
                            </td>
                            <td class="py-3 px-3 font-semibold">{{ $t->sender_name }}</td>
                            <td class="py-3 px-3 font-extrabold text-indigo-700">
                                {{ number_format((float) $t->amount, 2) }} {{ $t->currency }}</td>
                            <td class="py-3 px-3 text-slate-600">
                                {{ number_format((float) $t->exchange_rate_to_base, 4) }}</td>
                            <td class="py-3 px-3 text-sky-700 font-semibold">
                                ${{ number_format((float) $t->amount_usd, 2) }}</td>
                            <td class="py-3 px-3 font-bold text-emerald-700">
                                {{ number_format((float) $t->amount_base, 2) }} {{ $baseCurrency }}</td>
                            <td class="py-3 px-3 text-slate-500">
                                {{ $t->notes ?: '-' }}
                                @if ($t->proof_image_path)
                                    <a href="{{ asset('storage/' . $t->proof_image_path) }}" target="_blank"
                                        class="mr-1 inline-block text-xs px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-bold hover:underline">📎
                                        إثبات التحويل</a>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <form method="POST" action="{{ route('family-transfers.destroy', $t) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-rose-600 font-semibold hover:underline">حذف</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">لا توجد حوالات مسجلة بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
