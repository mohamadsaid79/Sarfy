<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">تعديل المصروف</h2>
        <span class="text-xs text-slate-500">يتم عكس الخصم السابق وتطبيق التعديل على المحفظة تلقائياً</span>
    </x-slot>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm max-w-3xl">
        <form method="POST" action="{{ route('expenses.update', $expense) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ</label>
                <input type="number" step="0.01" name="amount" required value="{{ old('amount', $expense->amount) }}" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                <select name="currency" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($activeCurrencies as $cur)
                        <option value="{{ $cur }}" @selected(old('currency', $expense->currency) === $cur)>{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">التصنيف</label>
                <select name="category_id" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $expense->category_id) == $cat->id)>{{ $cat->icon }} {{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">المحفظة</label>
                <select name="wallet_id" class="w-full rounded-xl border-slate-300 text-sm">
                    @foreach($wallets as $wallet)
                        <option value="{{ $wallet->id }}" @selected(old('wallet_id', $expense->wallet_id) == $wallet->id)>{{ $wallet->name }} ({{ $wallet->currency }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">سعر صرف يدوي (اختياري)</label>
                <input type="number" step="0.0001" name="manual_rate_to_base" value="{{ old('manual_rate_to_base', $expense->is_manual_rate ? $expense->exchange_rate_to_base : '') }}" placeholder="تلقائي" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">التاريخ والوقت</label>
                <input type="datetime-local" name="spent_at" value="{{ old('spent_at', $expense->spent_at->timezone($user->timezone ?: 'UTC')->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">الوصف</label>
                <input type="text" name="description" value="{{ old('description', $expense->description) }}" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">تحديث صورة الإيصال (اختياري)</label>
                @if($expense->receipt_path)
                    <div class="mb-2 text-xs">
                        <a href="{{ asset('storage/' . $expense->receipt_path) }}" target="_blank" class="text-sky-600 font-bold hover:underline">📎 عرض الإيصال الحالي</a>
                    </div>
                @endif
                <input type="file" name="receipt" accept="image/*" class="w-full text-xs text-slate-600">
            </div>
            <div class="sm:col-span-2 flex items-center justify-between pt-2">
                <a href="{{ route('expenses.index') }}" class="text-sm font-semibold text-slate-600 hover:underline">إلغاء والعودة</a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">
                    حفظ التعديلات
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
