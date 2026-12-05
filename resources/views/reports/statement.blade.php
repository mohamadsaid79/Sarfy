<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>كشف حساب شهري — {{ $month }} | صرفي</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Cairo', sans-serif; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body class="bg-white text-slate-900 p-8 max-w-4xl mx-auto">
    <div class="no-print mb-6 flex justify-between items-center bg-slate-100 p-4 rounded-xl">
        <span class="text-sm font-semibold">معاينة كشف الحساب الشهري للطباعة أو الحفظ كـ PDF</span>
        <button onclick="window.print()" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-bold">طباعة / حفظ PDF</button>
    </div>

    <div class="border-b-2 border-slate-900 pb-4 mb-6 flex justify-between items-start">
        <div>
            <h1 class="text-2xl font-extrabold"> (Sarfy / RateLedger)</h1>
            <p class="text-sm text-slate-600">كشف حساب المصاريف الشهري — {{ $month }}</p>
        </div>
        <div class="text-left text-sm">
            <div><strong>المستخدم:</strong> {{ $user->name }}</div>
            <div><strong>العملة الأساسية:</strong> {{ $user->base_currency }}</div>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6 bg-slate-50 p-4 rounded-xl border border-slate-200">
        <div>
            <div class="text-xs text-slate-500">إجمالي الإيداعات</div>
            <div class="text-lg font-extrabold text-emerald-700">{{ number_format((float)$totalDepositsBase, 2) }} {{ $user->base_currency }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">المستلم من الدولار</div>
            <div class="text-lg font-extrabold text-sky-700">${{ number_format((float)$totalUsdReceived, 2) }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">إجمالي المصاريف</div>
            <div class="text-lg font-extrabold text-indigo-700">{{ number_format((float)$totalBase, 2) }} {{ $user->base_currency }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">صافي التدفق</div>
            <div class="text-lg font-extrabold {{ $netCashFlowBase >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format((float)$netCashFlowBase, 2) }} {{ $user->base_currency }}</div>
        </div>
    </div>

    @if($deposits->isNotEmpty())
        <h2 class="font-bold text-sm mb-2">الإيداعات والفلوس المستلمة</h2>
        <table class="w-full text-xs text-right border-collapse mb-6">
            <thead>
                <tr class="border-b-2 border-slate-300 bg-slate-100">
                    <th class="p-2">التاريخ</th>
                    <th class="p-2">المحفظة</th>
                    <th class="p-2">الوصف</th>
                    <th class="p-2">المبلغ</th>
                    <th class="p-2">بالدولار</th>
                    <th class="p-2">بالعملة الأساسية</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($deposits as $row)
                    @php $tx = $row['tx']; @endphp
                    <tr>
                        <td class="p-2">{{ $tx->occurred_at->timezone($user->timezone ?: 'UTC')->format('Y-m-d H:i') }}</td>
                        <td class="p-2">{{ $tx->wallet?->name ?? '-' }}</td>
                        <td class="p-2">{{ $tx->description ?: '-' }}</td>
                        <td class="p-2 font-bold text-emerald-700">+{{ number_format((float)$tx->amount, 2) }} {{ $tx->currency }}</td>
                        <td class="p-2">${{ number_format((float)$row['amount_usd'], 2) }}</td>
                        <td class="p-2 font-bold">{{ number_format((float)$row['amount_base'], 2) }} {{ $user->base_currency }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2 class="font-bold text-sm mb-2">المصاريف</h2>

    <table class="w-full text-xs text-right border-collapse">
        <thead>
            <tr class="border-b-2 border-slate-300 bg-slate-100">
                <th class="p-2">التاريخ</th>
                <th class="p-2">التصنيف</th>
                <th class="p-2">الوصف</th>
                <th class="p-2">المبلغ</th>
                <th class="p-2">سعر الصرف</th>
                <th class="p-2">بالدولار</th>
                <th class="p-2">بالعملة الأساسية</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($expenses as $e)
                <tr>
                    <td class="p-2">{{ $e->spent_at->timezone($user->timezone)->format('Y-m-d H:i') }}</td>
                    <td class="p-2">{{ $e->category?->name ?? 'أخرى' }}</td>
                    <td class="p-2">{{ $e->description ?: '-' }}</td>
                    <td class="p-2 font-bold">{{ number_format((float)$e->amount, 2) }} {{ $e->currency }}</td>
                    <td class="p-2">{{ number_format((float)$e->exchange_rate_to_base, 4) }}</td>
                    <td class="p-2">${{ number_format((float)$e->amount_usd, 2) }}</td>
                    <td class="p-2 font-bold">{{ number_format((float)$e->amount_base, 2) }} {{ $e->base_currency }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <x-report-qr-footer :title="'كشف حساب شهري — ' . $month" />
</body>
</html>
