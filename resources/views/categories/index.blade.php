<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">التصنيفات وميزانية كل تصنيف</h2>
        <span class="text-xs text-slate-500">حدد سقفاً شهرياً لكل تصنيف لتتبع الاستهلاك وتلقي تنبيهات تلجرام عند 80%</span>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm h-fit">
            <h3 class="font-bold text-base mb-4">إضافة تصنيف جديد</h3>
            <form method="POST" action="{{ route('categories.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">اسم التصنيف</label>
                    <input type="text" name="name" required placeholder="مثلاً: دراسة وكتب" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">أيقونة (Emoji)</label>
                    <input type="text" name="icon" value="📚" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">الميزانية الشهرية ({{ $user->base_currency }}) — اختياري</label>
                    <input type="number" step="0.01" name="monthly_budget" placeholder="مثلاً: 4000" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">+ إضافة</button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="font-bold text-base mb-4">قائمة التصنيفات وميزانيات الشهر الحالي</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($categories as $category)
                    @php
                        $spent = (float) ($monthlySpentByCategory[$category->id] ?? 0);
                        $budget = (float) ($category->monthly_budget ?? 0);
                        $pct = $budget > 0 ? min(100, round(($spent / $budget) * 100, 1)) : 0;
                    @endphp
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="text-2xl">{{ $category->icon }}</span>
                                <div>
                                    <div class="font-bold text-sm text-slate-900">{{ $category->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $category->expenses_count }} عملية — مصروف الشهر: {{ number_format($spent, 2) }} {{ $user->base_currency }}</div>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">حذف</button>
                            </form>
                        </div>

                        @if($budget > 0)
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-semibold {{ $pct >= 80 ? 'text-rose-600' : 'text-slate-600' }}">الاستهلاك: {{ $pct }}%</span>
                                    <span class="text-slate-500">{{ number_format($spent, 0) }} / {{ number_format($budget, 0) }} {{ $user->base_currency }}</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full rounded-full {{ $pct >= 90 ? 'bg-rose-600' : ($pct >= 80 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('categories.budget', $category) }}" class="flex gap-2 pt-1">
                            @csrf @method('PUT')
                            <input type="number" step="0.01" name="monthly_budget" value="{{ $category->monthly_budget }}" placeholder="ميزانية ({{ $user->base_currency }})" class="w-full rounded-lg border-slate-300 text-xs">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold shrink-0">حفظ الحد</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
