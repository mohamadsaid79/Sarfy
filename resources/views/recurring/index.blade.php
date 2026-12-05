<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">الفواتير والمصاريف المتكررة</h2>
    </x-slot>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6">
        <h3 class="font-bold text-base mb-4">جدولة فاتورة متكررة</h3>
        <form method="POST" action="{{ route('recurring.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">العنوان</label>
                <input type="text" name="title" required placeholder="إيجار السكن / اشتراك نت" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ</label>
                <input type="number" step="0.01" name="amount" required class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                <select name="currency" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($activeCurrencies as $cur)
                        <option value="{{ $cur }}">{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">التكرار</label>
                <select name="frequency" class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="monthly">شهري</option>
                    <option value="weekly">أسبوعي</option>
                    <option value="yearly">سنوي</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">تاريخ الاستحقاق القادم</label>
                <input type="date" name="next_due_date" required value="{{ now()->format('Y-m-d') }}" class="w-full rounded-xl border-slate-300 text-sm">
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
            <div class="sm:col-span-2 lg:col-span-6 flex items-center justify-between mt-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="auto_record" value="1" checked class="rounded border-slate-300 text-indigo-600">
                    تسجيل تلقائي وخصم من المحفظة عند الاستحقاق
                </label>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">+ حفظ الجدولة</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
        <table class="w-full text-sm text-right">
            <thead class="text-xs text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2.5 px-3">الفاتورة</th>
                    <th class="py-2.5 px-3">المبلغ</th>
                    <th class="py-2.5 px-3">التكرار</th>
                    <th class="py-2.5 px-3">الاستحقاق القادم</th>
                    <th class="py-2.5 px-3">الحالة</th>
                    <th class="py-2.5 px-3">إجراء</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($bills as $bill)
                    <tr>
                        <td class="py-3 px-3 font-bold">{{ $bill->title }}</td>
                        <td class="py-3 px-3">{{ number_format((float)$bill->amount, 2) }} {{ $bill->currency }}</td>
                        <td class="py-3 px-3">{{ $bill->frequency === 'monthly' ? 'شهري' : ($bill->frequency === 'weekly' ? 'أسبوعي' : 'سنوي') }}</td>
                        <td class="py-3 px-3">
                            {{ $bill->next_due_date->format('Y-m-d') }}
                            @if($bill->is_active && $bill->next_due_date->lte(now()->startOfDay()))
                                <span class="mr-1 text-xs px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800">مستحقة</span>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ $bill->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $bill->is_active ? 'نشط' : 'متوقف' }}
                            </span>
                        </td>
                        <td class="py-3 px-3 flex flex-wrap items-center gap-2">
                            @if($bill->is_active)
                                <form method="POST" action="{{ route('recurring.pay', $bill) }}">@csrf
                                    <button class="text-xs px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">✓ تسجيل الدفع</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('recurring.toggle', $bill) }}">@csrf
                                <button class="text-xs font-semibold text-indigo-600 hover:underline">{{ $bill->is_active ? 'إيقاف' : 'تفعيل' }}</button>
                            </form>
                            <form method="POST" action="{{ route('recurring.destroy', $bill) }}">@csrf @method('DELETE')
                                <button class="text-xs font-semibold text-rose-600 hover:underline">حذف</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">لا توجد فواتير متكررة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
