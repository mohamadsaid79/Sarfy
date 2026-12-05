<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">سجل المصاريف</h2>
        <span class="text-xs text-slate-500">تثبيت سعر الصرف التاريخي لكل عملية</span>
    </x-slot>

    <!-- Recurring Match Alert -->
    @if(session('recurring_match'))
        @php $rm = session('recurring_match'); @endphp
        <div class="bg-amber-50 border border-amber-300 rounded-2xl p-5 mb-6">
            <div class="font-extrabold text-amber-900 text-base">
                🔁 تنبيه: دي فاتورة متكررة مجدولة — "{{ $rm['title'] }}"
            </div>
            <p class="text-sm text-amber-800 mt-1">
                هذه العملية تطابق الفاتورة المتكررة <strong>{{ $rm['title'] }}</strong> ({{ number_format((float)$rm['amount'], 2) }} {{ $rm['currency'] }} — الاستحقاق القادم: {{ $rm['next_due_date'] }}).
                هل تريد تسجيلها كدفعة للفاتورة المتكررة وتحديث موعد الاستحقاق القادم؟
            </p>
            <div class="mt-3 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('recurring.pay', $rm['bill_id']) }}">
                    @csrf
                    @if(old('amount'))<input type="hidden" name="amount" value="{{ old('amount') }}">@endif
                    @if(old('wallet_id'))<input type="hidden" name="wallet_id" value="{{ old('wallet_id') }}">@endif
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                        ✓ نعم، سجل دفع الفاتورة المتكررة
                    </button>
                </form>
                <form method="POST" action="{{ route('expenses.store') }}">
                    @csrf
                    <input type="hidden" name="force_normal" value="1">
                    <input type="hidden" name="amount" value="{{ old('amount') }}">
                    <input type="hidden" name="currency" value="{{ old('currency') }}">
                    <input type="hidden" name="category_id" value="{{ old('category_id') }}">
                    <input type="hidden" name="wallet_id" value="{{ old('wallet_id') }}">
                    <input type="hidden" name="manual_rate_to_base" value="{{ old('manual_rate_to_base') }}">
                    <input type="hidden" name="description" value="{{ old('description') }}">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold">
                        تسجيل كمصروف عادي فقط
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Due Recurring Bills Quick Pay -->
    @if(isset($dueBills) && $dueBills->isNotEmpty())
        <div class="bg-indigo-50 border border-indigo-200 rounded-2xl p-4 mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm font-bold text-indigo-900">
                🔔 لديك {{ $dueBills->count() }} فواتير متكررة مستحقة الدفع:
                <span class="font-normal text-indigo-700">
                    {{ $dueBills->pluck('title')->implode('، ') }}
                </span>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($dueBills as $dueBill)
                    <form method="POST" action="{{ route('recurring.pay', $dueBill) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                            ✓ دفع {{ $dueBill->title }} ({{ number_format((float)$dueBill->amount, 2) }} {{ $dueBill->currency }})
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Add Expense Form -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6">
        <h3 class="font-bold text-base text-slate-900 mb-4">إضافة مصروف جديد</h3>
        <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ</label>
                <input type="number" step="0.01" name="amount" required value="{{ old('amount') }}" placeholder="250" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                <select name="currency" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($activeCurrencies as $cur)
                        <option value="{{ $cur }}" @selected($cur === $user->base_currency)>{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">التصنيف</label>
                <select name="category_id" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المحفظة</label>
                <select name="wallet_id" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($wallets as $wallet)
                        <option value="{{ $wallet->id }}" @selected($wallet->is_default)>{{ $wallet->name }} ({{ $wallet->currency }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">سعر صرف يدوي (اختياري)</label>
                <input type="number" step="0.0001" name="manual_rate_to_base" placeholder="تلقائي" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">الوصف</label>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="تفاصيل المصروف" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">صورة الفاتورة / الإيصال (اختياري)</label>
                <input type="file" name="receipt" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-semibold">
            </div>
            <div class="sm:col-span-2 lg:col-span-3 flex items-end justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
                    + تسجيل المصروف
                </button>
            </div>
        </form>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm mb-6">
        <form method="GET" action="{{ route('expenses.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">الشهر</label>
                <input type="month" name="month" value="{{ $selectedMonth }}" class="rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">التصنيف</label>
                <select name="category_id" class="rounded-xl border-slate-300 text-sm">
                    <option value="">الكل</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->icon }} {{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                <select name="currency" class="rounded-xl border-slate-300 text-sm">
                    <option value="">الكل</option>
                    @foreach($activeCurrencies as $cur)
                        <option value="{{ $cur }}" @selected(request('currency') === $cur)>{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">بحث في الوصف</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث عن غداء، نت..." class="rounded-xl border-slate-300 text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">تصفية</button>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">التصنيف</th>
                        <th class="py-2.5 px-3">الوصف</th>
                        <th class="py-2.5 px-3">المحفظة</th>
                        <th class="py-2.5 px-3">المبلغ</th>
                        <th class="py-2.5 px-3">سعر الصرف</th>
                        <th class="py-2.5 px-3">المعادل ({{ $user->base_currency }})</th>
                        <th class="py-2.5 px-3">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expenses as $expense)
                        <tr>
                            <td class="py-3 px-3 text-slate-500">{{ $expense->spent_at->timezone($user->timezone ?: 'UTC')->format('Y-m-d H:i') }}</td>
                            <td class="py-3 px-3 font-semibold">{{ $expense->category?->icon }} {{ $expense->category?->name ?? 'أخرى' }}</td>
                            <td class="py-3 px-3">
                                {{ $expense->description ?: '-' }}
                                @if($expense->receipt_path)
                                    <a href="{{ asset('storage/' . $expense->receipt_path) }}" target="_blank" class="mr-1 inline-block text-xs px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-bold hover:underline">📎 إيصال</a>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-500">{{ $expense->wallet?->name ?? '-' }}</td>
                            <td class="py-3 px-3 font-bold">{{ number_format((float)$expense->amount, 2) }} {{ $expense->currency }}</td>
                            <td class="py-3 px-3 text-xs text-slate-500">
                                {{ number_format((float)$expense->exchange_rate_to_base, 4) }}
                                @if($expense->is_manual_rate) <span class="text-amber-600 font-bold">(يدوي)</span> @endif
                            </td>
                            <td class="py-3 px-3 font-bold text-indigo-600">{{ number_format((float)$expense->amount_base, 2) }} {{ $expense->base_currency }}</td>
                            <td class="py-3 px-3 flex items-center gap-3">
                                <a href="{{ route('expenses.edit', $expense) }}" class="text-xs font-semibold text-indigo-600 hover:underline">تعديل</a>
                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('حذف المصروف واسترداد المبلغ للمحفظة؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">حذف</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">لا توجد مصاريف مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $expenses->links() }}</div>
    </div>
</x-app-layout>
