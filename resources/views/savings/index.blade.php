<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">أهداف الادخار (الحصالة)</h2>
        <span class="text-xs text-slate-500">حدد أهدافك المالية وتابع نسبة التوفير حتى تحقيق الهدف</span>
    </x-slot>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm mb-6">
        <h3 class="font-bold text-base mb-4">إنشاء هدف ادخار جديد</h3>
        <form method="POST" action="{{ route('savings.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">اسم الهدف</label>
                <input type="text" name="title" required placeholder="شراء لابتوب / صندوق طوارئ" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ المستهدف</label>
                <input type="number" step="0.01" name="target_amount" required placeholder="1000" class="w-full rounded-xl border-slate-300 text-sm">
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
                <label class="block text-xs font-semibold text-slate-600 mb-1">تاريخ مستهدف (اختياري)</label>
                <input type="date" name="target_date" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-5 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">+ إضافة الهدف</button>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($goals as $goal)
            @php $pct = $goal->progressPercent(); @endphp
            <div class="bg-white rounded-2xl p-6 border {{ $goal->status === 'completed' ? 'border-emerald-300 bg-emerald-50/20' : 'border-slate-200' }} shadow-sm space-y-4">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-base text-slate-900">{{ $goal->title }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ $goal->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }}">
                                {{ $goal->status === 'completed' ? 'مكتمل 🎉' : 'نشط' }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            @if($goal->target_date) موعد مستهدف: {{ $goal->target_date->format('Y-m-d') }} @endif
                            @if($goal->wallet) • المحفظة: {{ $goal->wallet->name }} @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('savings.destroy', $goal) }}">
                        @csrf @method('DELETE')
                        <button class="text-xs font-semibold text-rose-600 hover:underline">حذف</button>
                    </form>
                </div>

                <div>
                    <div class="flex justify-between text-xs font-bold mb-1.5">
                        <span class="text-indigo-700">المدخر: {{ number_format((float)$goal->saved_amount, 2) }} {{ $goal->currency }} ({{ $pct }}%)</span>
                        <span class="text-slate-600">الهدف: {{ number_format((float)$goal->target_amount, 2) }} {{ $goal->currency }}</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full {{ $goal->status === 'completed' ? 'bg-emerald-500' : 'bg-indigo-600' }}" style="width: {{ $pct }}%"></div>
                    </div>
                    @if($goal->status !== 'completed')
                        <div class="text-xs text-slate-500 mt-1">المتبقي للهدف: {{ number_format($goal->remainingAmount(), 2) }} {{ $goal->currency }}</div>
                    @endif
                </div>

                @if($goal->status !== 'completed')
                    <form method="POST" action="{{ route('savings.contribute', $goal) }}" class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="number" step="0.01" name="amount" required placeholder="مبلغ الإيداع للهدف" class="w-36 rounded-xl border-slate-300 text-xs">
                        @if($goal->wallet_id)
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                                <input type="checkbox" name="deduct_from_wallet" value="1" checked class="rounded border-slate-300 text-indigo-600">
                                خصم من المحفظة
                            </label>
                        @endif
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ إضافة مدخرات</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="md:col-span-2 bg-white rounded-2xl p-8 text-center text-slate-400 border border-slate-200">لا توجد أهداف ادخار مسجلة بعد.</div>
        @endforelse
    </div>
</x-app-layout>
