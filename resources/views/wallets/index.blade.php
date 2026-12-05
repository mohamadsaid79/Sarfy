<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900">إدارة المحافظ والأرصدة والصرافة</h2>
        <span class="text-xs text-slate-500">إيداع رصيد، خصم المصاريف، وحساب متوسط سعر الصرف الفعلي</span>
    </x-slot>

    <!-- Wallet Cards + Deposit -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-6">
        @foreach($wallets as $wallet)
            <div class="bg-white rounded-2xl p-5 border {{ $wallet->is_default ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200' }} shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-base text-slate-900">{{ $wallet->name }}</span>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">
                            {{ $wallet->type === 'bank' ? 'حساب بنكي' : ($wallet->type === 'ewallet' ? 'محفظة إلكترونية' : 'كاش') }}
                        </span>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold {{ (float)$wallet->balance < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ number_format((float)$wallet->balance, 2) }} <span class="text-sm">{{ $wallet->currency }}</span>
                    </div>
                    @if($wallet->weighted_avg_rate_to_usd)
                        <div class="mt-1 text-xs text-slate-500">
                            متوسط التكلفة الفعلي: 1 USD = {{ number_format((float)$wallet->weighted_avg_rate_to_usd, 4) }} {{ $wallet->currency }}
                        </div>
                    @endif
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100">
                    <form method="POST" action="{{ route('wallets.deposit', $wallet) }}" class="space-y-2">
                        @csrf
                        <div class="flex gap-2">
                            <input type="number" step="0.01" name="amount" required placeholder="مبلغ الإيداع" class="w-full rounded-xl border-slate-300 text-xs">
                            <input type="text" name="description" placeholder="وصف الإيداع" class="w-full rounded-xl border-slate-300 text-xs">
                            <button type="submit" class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shrink-0">
                                + إيداع رصيد
                            </button>
                        </div>
                        @if(strtoupper($wallet->currency) !== 'USD')
                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <label class="inline-flex items-center gap-1.5">
                                    <input type="checkbox" name="is_usd_source" value="1" class="rounded border-slate-300 text-indigo-600">
                                    مستلم من دولار (USD)
                                </label>
                                <input type="number" step="0.01" name="usd_amount" placeholder="المبلغ بالدولار (اختياري)" class="w-40 rounded-lg border-slate-300 text-xs py-1">
                            </div>
                        @endif
                    </form>
                    @if(!$wallet->is_default)
                        <form method="POST" action="{{ route('wallets.default', $wallet) }}" class="mt-2">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-indigo-600 hover:underline">تعيين كمحفظة افتراضية ★</button>
                        </form>
                    @else
                        <div class="mt-2 text-xs font-bold text-indigo-600">★ المحفظة الافتراضية</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- Create Wallet & FX Exchange -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="font-bold text-base text-slate-900 mb-4">إنشاء محفظة جديدة</h3>
            <form method="POST" action="{{ route('wallets.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">اسم المحفظة</label>
                    <input type="text" name="name" required placeholder="مثلاً: بنك زراعات / كاش دولار" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">النوع</label>
                    <select name="type" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="cash">كاش</option>
                        <option value="bank">حساب بنكي</option>
                        <option value="ewallet">محفظة إلكترونية</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">العملة</label>
                    <select name="currency" class="w-full rounded-xl border-slate-300 text-sm">
                        @foreach($currencies as $code => $label)
                            <option value="{{ $code }}" @selected($code === $user->base_currency)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">الرصيد الافتتاحي</label>
                    <input type="number" step="0.01" name="initial_balance" value="0" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold">
                        + إنشاء المحفظة
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <h3 class="font-bold text-base text-slate-900 mb-4">تحويل صرافة بين المحافظ (FX Exchange)</h3>
            @if($wallets->count() >= 2)
                <form method="POST" action="{{ route('wallets.exchange') }}"
                      x-data="{ fromAmount: '', toAmount: '', rate: '', calcTo() { if (this.fromAmount && this.rate) this.toAmount = (parseFloat(this.fromAmount) * parseFloat(this.rate)).toFixed(2); }, calcRate() { if (this.fromAmount && this.toAmount && parseFloat(this.fromAmount) > 0) this.rate = (parseFloat(this.toAmount) / parseFloat(this.fromAmount)).toFixed(4); } }"
                      class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">من محفظة</label>
                        <select name="from_wallet_id" class="w-full rounded-xl border-slate-300 text-sm">
                            @foreach($wallets as $w)
                             <option value="{{ $w->id }}" @selected($loop->index === 1)>{{ $w->name }} ({{ $w->currency }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">إلى محفظة</label>
                        <select name="to_wallet_id" class="w-full rounded-xl border-slate-300 text-sm">
                            @foreach($wallets as $w)
                               <option value="{{ $w->id }}">{{ $w->name }} ({{ $w->currency }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ المصروف</label>
                        <input type="number" step="0.01" name="from_amount" x-model="fromAmount" @input="calcTo()" required placeholder="100" class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">المبلغ بعد الصرف</label>
                        <input type="number" step="0.01" name="to_amount" x-model="toAmount" @input="calcRate()" required placeholder="3400" class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">سعر الصرف الفعلي</label>
                        <input type="number" step="0.0001" name="exchange_rate" x-model="rate" @input="calcTo()" placeholder="تلقائي" class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                
                    <div> 
                        <label class="block text-xs font-semibold text-slate-600 mb-1">وصف العملية</label>
                        <input type="text" name="description" placeholder="فك 100 دولار" class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold">
                            تسجيل عملية الصرافة
                        </button>
                    </div>
                </form>
            @else
                <p class="text-sm text-slate-500">تحتاج إلى محفظتين على الأقل لتنفيذ تحويل صرافة بين العملات.</p>
            @endif
        </div>
    </div>

    <!-- Wallet Transactions Ledger -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
        <h3 class="font-bold text-base text-slate-900 mb-4">دفتر حركات الرصيد</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">المحفظة</th>
                        <th class="py-2.5 px-3">النوع</th>
                        <th class="py-2.5 px-3">المبلغ</th>
                        <th class="py-2.5 px-3">الرصيد بعد العملية</th>
                        <th class="py-2.5 px-3">البيان</th>
                        <th class="py-2.5 px-3">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        @php
                            $isPositive = in_array($tx->type, ['deposit', 'transfer_in', 'adjustment']);
                            $typeLabels = [
                                'deposit' => 'إيداع رصيد',
                                'expense' => 'خصم مصروف',
                                'transfer_out' => 'صرافة (صادر)',
                                'transfer_in' => 'صرافة (وارد)',
                                'adjustment' => 'استرداد/تسوية',
                            ];
                        @endphp
                        <tr>
                            <td class="py-3 px-3 text-slate-500">{{ $tx->occurred_at->timezone($user->timezone ?: 'UTC')->format('Y-m-d H:i') }}</td>
                            <td class="py-3 px-3 font-semibold">{{ $tx->wallet?->name }}</td>
                            <td class="py-3 px-3">
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full {{ $isPositive ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $typeLabels[$tx->type] ?? $tx->type }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-bold {{ $isPositive ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $isPositive ? '+' : '-' }}{{ number_format((float)$tx->amount, 2) }} {{ $tx->currency }}
                            </td>
                            <td class="py-3 px-3 font-bold text-slate-800">{{ number_format((float)$tx->balance_after, 2) }} {{ $tx->currency }}</td>
                            <td class="py-3 px-3 text-slate-600">{{ $tx->description }}</td>
                            <td class="py-3 px-3">
                                @if(in_array($tx->type, ['deposit', 'adjustment'], true))
                                    <form method="POST" action="{{ route('wallets.transactions.destroy', $tx) }}" onsubmit="return confirm('حذف هذه الحركة وعكس قيمتها من رصيد المحفظة؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">حذف</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">لا توجد حركات مسجلة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    </div>
</x-app-layout>
