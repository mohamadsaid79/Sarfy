<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">إدارة الديون (لي وعليّ)</h2>
        <span class="text-xs text-slate-500">تتبع المبالغ التي أعطيتها للآخرين أو أخذتها منهم مع دعم السداد الجزئي</span>
    </x-slot>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">ديون لك (أنا اللي عطيت)</div>
            <div class="mt-2 text-2xl font-extrabold text-emerald-600">{{ number_format((float)$totalLentBase, 2) }} {{ $baseCurrency }}</div>
            @if(!empty($lentByCurrency))
                <div class="mt-1 text-xs text-slate-500">
                    @foreach($lentByCurrency as $cur => $sum)
                        <span class="inline-block ml-2">{{ number_format((float)$sum, 2) }} {{ $cur }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">ديون عليك (أنا اللي أخذت)</div>
            <div class="mt-2 text-2xl font-extrabold text-rose-600">{{ number_format((float)$totalBorrowedBase, 2) }} {{ $baseCurrency }}</div>
            @if(!empty($borrowedByCurrency))
                <div class="mt-1 text-xs text-slate-500">
                    @foreach($borrowedByCurrency as $cur => $sum)
                        <span class="inline-block ml-2">{{ number_format((float)$sum, 2) }} {{ $cur }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">صافي الديون ({{ $openCount }} مفتوح)</div>
            <div class="mt-2 text-2xl font-extrabold {{ $netDebtsBase >= 0 ? 'text-indigo-600' : 'text-amber-600' }}">
                {{ $netDebtsBase >= 0 ? '+' : '' }}{{ number_format((float)$netDebtsBase, 2) }} {{ $baseCurrency }}
            </div>
            <div class="mt-1 text-xs text-slate-500">{{ $netDebtsBase >= 0 ? 'الصافي لصالحك' : 'الصافي مستحق عليك' }}</div>
        </div>
    </div>

    <!-- Add Debt Form -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6">
        <h3 class="font-bold text-base mb-4">تسجيل دين جديد</h3>
        <form method="POST" action="{{ route('debts.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">نوع الدين</label>
                <select name="type" class="w-full rounded-xl border-slate-300 text-sm" required>
                    <option value="lent">أنا اللي عطيت (لي عند شخص)</option>
                    <option value="borrowed">أنا اللي أخذت (عليّ لشخص)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">اسم الشخص</label>
                <input type="text" name="person_name" required placeholder="أحمد / محمد" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ</label>
                <input type="number" step="0.01" name="amount" required placeholder="500" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                <select name="currency" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($activeCurrencies as $cur)
                        <option value="{{ $cur }}" @selected($cur === $baseCurrency)>{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المحفظة المرتبطة (اختياري)</label>
                <select name="wallet_id" class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="">بدون ربط بمحفظة</option>
                    @foreach($wallets as $w)
                        <option value="{{ $w->id }}">{{ $w->name }} ({{ $w->currency }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">تاريخ الدين</label>
                <input type="date" name="occurred_at" required value="{{ now()->format('Y-m-d') }}" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">تاريخ السداد المتوقع (اختياري)</label>
                <input type="date" name="due_date" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">ملاحظات</label>
                <input type="text" name="notes" placeholder="سبب الدين أو تفاصيل" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-3 mt-1">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="affect_wallet" value="1" class="rounded border-slate-300 text-indigo-600">
                    تحديث رصيد المحفظة المختارة تلقائياً (خصم إذا عطيت / إضافة إذا أخذت)
                </label>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">+ حفظ الدين</button>
            </div>
        </form>
    </div>

    <!-- Filters -->
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <a href="{{ route('debts.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ !$filterType && !$filterStatus ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">الكل</a>
        <a href="{{ route('debts.index', ['type' => 'lent']) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $filterType === 'lent' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">أنا اللي عطيت (لي)</a>
        <a href="{{ route('debts.index', ['type' => 'borrowed']) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $filterType === 'borrowed' ? 'bg-rose-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">أنا اللي أخذت (عليّ)</a>
        <a href="{{ route('debts.index', ['status' => 'open']) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $filterStatus === 'open' ? 'bg-amber-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">غير مسدد</a>
        <a href="{{ route('debts.index', ['status' => 'settled']) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $filterStatus === 'settled' ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">مسدد بالكامل</a>
    </div>

    <!-- Debts List -->
    <div class="space-y-4">
        @forelse($debts as $debt)
            @php $remaining = $debt->remainingAmount(); @endphp
            <div class="bg-white rounded-2xl p-5 border {{ $debt->status === 'settled' ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200' }} shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs px-2.5 py-0.5 rounded-full font-bold {{ $debt->isLent() ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $debt->isLent() ? 'عطيت (لك عنده)' : 'أخذت (عليك له)' }}
                            </span>
                            <span class="font-extrabold text-base text-slate-900">{{ $debt->person_name }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ $debt->status === 'settled' ? 'bg-emerald-100 text-emerald-700' : ($debt->status === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                {{ $debt->status === 'settled' ? 'مسدد ✓' : ($debt->status === 'partial' ? 'سداد جزئي' : 'مفتوح') }}
                            </span>
                        </div>
                        <div class="mt-1.5 text-xs text-slate-500 flex flex-wrap gap-3">
                            <span>التاريخ: {{ $debt->occurred_at->format('Y-m-d') }}</span>
                            @if($debt->due_date)
                                <span>الاستحقاق: {{ $debt->due_date->format('Y-m-d') }}</span>
                            @endif
                            @if($debt->wallet)
                                <span>المحفظة: {{ $debt->wallet->name }}</span>
                            @endif
                            @if($debt->notes)
                                <span>ملاحظة: {{ $debt->notes }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="text-left">
                        <div class="font-extrabold text-lg {{ $debt->isLent() ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ number_format((float)$debt->amount, 2) }} {{ $debt->currency }}
                        </div>
                        @if($debt->status !== 'settled')
                            <div class="text-xs text-slate-600">
                                المتبقي: <strong>{{ number_format($remaining, 2) }} {{ $debt->currency }}</strong>
                                @if((float)$debt->paid_amount > 0)
                                    (تم سداد {{ number_format((float)$debt->paid_amount, 2) }})
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    @if($debt->status !== 'settled')
                        <form method="POST" action="{{ route('debts.settle', $debt) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="number" step="0.01" name="pay_amount" value="{{ $remaining }}" max="{{ $remaining }}" min="0.01" class="w-28 rounded-xl border-slate-300 text-xs">
                            @if($debt->wallet_id)
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                                    <input type="checkbox" name="affect_wallet" value="1" checked class="rounded border-slate-300 text-indigo-600">
                                    تحديث المحفظة
                                </label>
                            @endif
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                                ✓ تسجيل سداد
                            </button>
                        </form>
                    @else
                        <span class="text-xs font-bold text-emerald-700">تمت التسوية بالكامل {{ $debt->settled_at ? 'بتاريخ ' . $debt->settled_at->format('Y-m-d') : '' }}</span>
                    @endif

                    <form method="POST" action="{{ route('debts.destroy', $debt) }}">
                        @csrf @method('DELETE')
                        <button class="text-xs text-rose-600 font-semibold hover:underline">حذف</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center text-slate-400 border border-slate-200">لا توجد ديون مسجلة حالياً.</div>
        @endforelse
    </div>
</x-app-layout>
