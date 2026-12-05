<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">التقارير والتصدير</h2>
        <span class="text-xs text-slate-500">تقرير دقيق للإيداعات، الفلوس المستلمة من الدولار، والمصاريف الشهرية</span>
    </x-slot>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('reports.index') }}" class="flex items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">اختر الشهر</label>
                <input type="month" name="month" value="{{ $month }}" class="rounded-xl border-slate-300 text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">عرض التقرير</button>
        </form>

        <div class="flex gap-3">
            <a href="{{ route('reports.export-csv', ['month' => $month]) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                ⬇ تصدير CSV (متوافق مع Excel)
            </a>
            <a href="{{ route('reports.statement', ['month' => $month]) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">
                🖨 كشف حساب PDF / طباعة
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-semibold">إجمالي الإيداعات ({{ $deposits->count() }} عملية)</div>
            <div class="mt-2 text-2xl font-extrabold text-emerald-600">{{ number_format((float)$totalDepositsBase, 2) }} {{ $user->base_currency }}</div>
            <div class="mt-1 text-xs text-slate-500">المعادل: ${{ number_format((float)$totalDepositsUsd, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-semibold">الفلوس المستلمة من الدولار ({{ $usdInflows->count() }})</div>
            <div class="mt-2 text-2xl font-extrabold text-sky-600">${{ number_format((float)$totalUsdReceived, 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">المعادل: {{ number_format((float)$totalUsdReceivedBase, 2) }} {{ $user->base_currency }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-semibold">إجمالي المصاريف ({{ $expenses->count() }} عملية)</div>
            <div class="mt-2 text-2xl font-extrabold text-indigo-600">{{ number_format((float)$totalBase, 2) }} {{ $user->base_currency }}</div>
            <div class="mt-1 text-xs text-slate-500">المعادل: ${{ number_format((float)$totalUsd, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-semibold">صافي التدفق النقدي للشهر</div>
            <div class="mt-2 text-2xl font-extrabold {{ $netCashFlowBase >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                {{ $netCashFlowBase >= 0 ? '+' : '' }}{{ number_format((float)$netCashFlowBase, 2) }} {{ $user->base_currency }}
            </div>
            <div class="mt-1 text-xs text-slate-500">الإيداعات ناقص المصاريف</div>
        </div>
    </div>

    <!-- Dedicated USD Inflows Report -->
    <div class="bg-white rounded-2xl p-6 border border-sky-200 shadow-sm mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">💵 تقرير مخصص: الفلوس المستلمة من الدولار (USD)</h3>
                <p class="text-xs text-slate-500">يشمل الإيداعات المباشرة بالدولار، تحويلات الصرافة من محفظة دولار، والإيداعات الموسومة كمستلمة من دولار</p>
            </div>
            <div class="text-sm font-extrabold text-sky-700 bg-sky-50 px-3 py-1.5 rounded-xl">
                الإجمالي: ${{ number_format((float)$totalUsdReceived, 2) }} ({{ number_format((float)$totalUsdReceivedBase, 2) }} {{ $user->base_currency }})
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">النوع</th>
                        <th class="py-2.5 px-3">المحفظة المستلمة</th>
                        <th class="py-2.5 px-3">القيمة بالدولار</th>
                        <th class="py-2.5 px-3">المبلغ المستلم</th>
                        <th class="py-2.5 px-3">سعر الصرف الفعلي</th>
                        <th class="py-2.5 px-3">الوصف</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($usdInflows as $row)
                        @php $tx = $row['tx']; @endphp
                        <tr>
                            <td class="py-3 px-3 text-slate-500">{{ $tx->occurred_at->timezone($user->timezone ?: 'UTC')->format('Y-m-d H:i') }}</td>
                            <td class="py-3 px-3">
                                <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ $tx->type === 'transfer_in' ? 'bg-amber-50 text-amber-700' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $tx->type === 'transfer_in' ? 'تحويل من دولار' : (strtoupper($tx->currency) === 'USD' ? 'إيداع دولار مباشر' : 'إيداع مستلم من دولار') }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-semibold">{{ $tx->wallet?->name ?? '-' }}</td>
                            <td class="py-3 px-3 font-extrabold text-sky-700">${{ number_format((float)$row['usd_amount'], 2) }}</td>
                            <td class="py-3 px-3 font-bold text-emerald-700">{{ number_format((float)$tx->amount, 2) }} {{ $tx->currency }}</td>
                            <td class="py-3 px-3 text-slate-500">
                                {{ $row['usd_amount'] > 0 ? number_format((float)$tx->amount / (float)$row['usd_amount'], 4) : '-' }}
                            </td>
                            <td class="py-3 px-3">{{ $tx->description ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">لا توجد مبالغ مستلمة من الدولار مسجلة في هذا الشهر.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Dedicated Deposits Report -->
    <div class="bg-white rounded-2xl p-6 border border-emerald-200 shadow-sm mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">💰 تقرير الإيداعات والأرصدة المضافة</h3>
                <p class="text-xs text-slate-500">تفصيل جميع الإيداعات المسجلة في المحافظ خلال الشهر</p>
            </div>
            <div class="text-sm font-extrabold text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-xl">
                الإجمالي: {{ number_format((float)$totalDepositsBase, 2) }} {{ $user->base_currency }}
            </div>
        </div>

        @if($depositsByWallet->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-4">
                @foreach($depositsByWallet as $wb)
                    <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-100">
                        <div class="text-xs font-bold text-slate-700">{{ $wb['wallet_name'] }} ({{ $wb['count'] }} إيداع)</div>
                        <div class="mt-1 text-lg font-extrabold text-emerald-700">{{ number_format($wb['total_amount'], 2) }} {{ $wb['currency'] }}</div>
                        <div class="text-xs text-slate-500">المعادل: {{ number_format($wb['total_base'], 2) }} {{ $user->base_currency }} (${{ number_format($wb['total_usd'], 2) }})</div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">المحفظة</th>
                        <th class="py-2.5 px-3">المبلغ المودع</th>
                        <th class="py-2.5 px-3">بالدولار</th>
                        <th class="py-2.5 px-3">بالعملة الأساسية</th>
                        <th class="py-2.5 px-3">الرصيد بعد الإيداع</th>
                        <th class="py-2.5 px-3">الوصف</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($deposits as $row)
                        @php $tx = $row['tx']; @endphp
                        <tr>
                            <td class="py-3 px-3 text-slate-500">{{ $tx->occurred_at->timezone($user->timezone ?: 'UTC')->format('Y-m-d H:i') }}</td>
                            <td class="py-3 px-3 font-semibold">{{ $tx->wallet?->name ?? '-' }}</td>
                            <td class="py-3 px-3 font-bold text-emerald-700">+{{ number_format((float)$tx->amount, 2) }} {{ $tx->currency }}</td>
                            <td class="py-3 px-3 text-slate-500">${{ number_format((float)$row['amount_usd'], 2) }}</td>
                            <td class="py-3 px-3 font-bold">{{ number_format((float)$row['amount_base'], 2) }} {{ $user->base_currency }}</td>
                            <td class="py-3 px-3 text-slate-600">{{ number_format((float)$tx->balance_after, 2) }} {{ $tx->currency }}</td>
                            <td class="py-3 px-3">
                                {{ $tx->description ?: '-' }}
                                @if($tx->is_usd_source)
                                    <span class="mr-1 text-xs px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-bold">USD</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">لا توجد إيداعات مسجلة لهذا الشهر.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Expenses Table -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6">
        <h3 class="font-extrabold text-base text-slate-900 mb-4">🧾 تفصيل المصاريف</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">التصنيف</th>
                        <th class="py-2.5 px-3">الوصف</th>
                        <th class="py-2.5 px-3">المبلغ</th>
                        <th class="py-2.5 px-3">سعر الصرف</th>
                        <th class="py-2.5 px-3">بالدولار</th>
                        <th class="py-2.5 px-3">بالعملة الأساسية</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expenses as $e)
                        <tr>
                            <td class="py-3 px-3 text-slate-500">{{ $e->spent_at->timezone($user->timezone ?: 'UTC')->format('Y-m-d H:i') }}</td>
                            <td class="py-3 px-3 font-semibold">{{ $e->category?->name ?? 'أخرى' }}</td>
                            <td class="py-3 px-3">{{ $e->description ?: '-' }}</td>
                            <td class="py-3 px-3 font-bold">{{ number_format((float)$e->amount, 2) }} {{ $e->currency }}</td>
                            <td class="py-3 px-3 text-slate-500">{{ number_format((float)$e->exchange_rate_to_base, 4) }}</td>
                            <td class="py-3 px-3 text-slate-500">${{ number_format((float)$e->amount_usd, 2) }}</td>
                            <td class="py-3 px-3 font-bold text-indigo-600">{{ number_format((float)$e->amount_base, 2) }} {{ $e->base_currency }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">لا توجد مصاريف لهذا الشهر.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Month-over-Month Comparison -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">📊 مقارنة المصاريف مع الشهر السابق ({{ $prevMonth }})</h3>
                <p class="text-xs text-slate-500">مقارنة إجمالي المصاريف وكل تصنيف مقارنة بالشهر الماضي</p>
            </div>
            <div class="text-sm font-extrabold {{ ($momExpensesDiffPct ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                الإجمالي: {{ number_format((float)$totalBase, 2) }} مقابل {{ number_format((float)$prevTotalBase, 2) }} {{ $user->base_currency }}
                @if($momExpensesDiffPct !== null)
                    ({{ $momExpensesDiffPct > 0 ? '+' : '' }}{{ $momExpensesDiffPct }}%)
                @endif
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">التصنيف</th>
                        <th class="py-2.5 px-3">الشهر الحالي ({{ $month }})</th>
                        <th class="py-2.5 px-3">الشهر السابق ({{ $prevMonth }})</th>
                        <th class="py-2.5 px-3">الفرق</th>
                        <th class="py-2.5 px-3">نسبة التغير</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($momCategories as $row)
                        <tr>
                            <td class="py-2.5 px-3 font-bold">{{ $row['name'] }}</td>
                            <td class="py-2.5 px-3 font-semibold">{{ number_format($row['current'], 2) }} {{ $user->base_currency }}</td>
                            <td class="py-2.5 px-3 text-slate-500">{{ number_format($row['previous'], 2) }} {{ $user->base_currency }}</td>
                            <td class="py-2.5 px-3 font-bold {{ $row['diff'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $row['diff'] > 0 ? '+' : '' }}{{ number_format($row['diff'], 2) }}
                            </td>
                            <td class="py-2.5 px-3 text-xs font-bold {{ ($row['pct'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $row['pct'] !== null ? (($row['pct'] > 0 ? '+' : '') . $row['pct'] . '%') : 'جديد' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400">لا توجد بيانات للمقارنة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-report-qr-footer :title="'التقرير الشهري الشامل — ' . $month" />
</x-app-layout>
