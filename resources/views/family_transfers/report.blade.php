<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تقرير حوالات الأهل — {{ $selectedMonth ?: 'كل الشهور' }} | صرفي</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Cairo', sans-serif; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body class="bg-white text-slate-900 p-8 max-w-5xl mx-auto">
    <div class="no-print mb-6 flex justify-between items-center bg-slate-100 p-4 rounded-xl">
        <span class="text-sm font-semibold">تقرير حوالات الأهل متعدد العملات للطباعة أو الحفظ كـ PDF</span>
        <button onclick="window.print()" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-bold">طباعة / حفظ PDF</button>
    </div>

    <div class="border-b-2 border-slate-900 pb-4 mb-6 flex justify-between items-start">
        <div>
            <h1 class="text-2xl font-extrabold"> Sarfy — تقرير حوالات الأهل</h1>
            <p class="text-sm text-slate-600">الفترة: {{ $selectedMonth ?: 'جميع الشهور المسجلة' }}</p>
        </div>
        <div class="text-left text-sm">
            <div><strong>المستخدم:</strong> {{ $user->name }}</div>
            <div><strong>العملة الأساسية:</strong> {{ $baseCurrency }}</div>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-6 bg-slate-50 p-4 rounded-xl border border-slate-200">
        <div>
            <div class="text-xs text-slate-500">الإجمالي بالعملات المتعددة</div>
            <div class="text-sm font-extrabold text-indigo-700 mt-1">
                @foreach($grandTotalsByCurrency as $cur => $sum)
                    <span class="inline-block ml-2">{{ number_format((float)$sum, 2) }} {{ $cur }}</span>
                @endforeach
            </div>
        </div>
        <div>
            <div class="text-xs text-slate-500">المعادل بالدولار الأمريكي</div>
            <div class="text-xl font-extrabold text-sky-700">${{ number_format((float)$grandTotalUsd, 2) }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">المعادل بالعملة الأساسية</div>
            <div class="text-xl font-extrabold text-emerald-700">{{ number_format((float)$grandTotalBase, 2) }} {{ $baseCurrency }}</div>
        </div>
    </div>

    <h2 class="font-bold text-sm mb-2">ملخص كل الشهور</h2>
    <table class="w-full text-xs text-right border-collapse mb-6">
        <thead>
            <tr class="border-b-2 border-slate-300 bg-slate-100">
                <th class="p-2">الشهر</th>
                <th class="p-2">العدد</th>
                <th class="p-2">الإجمالي بالعملات</th>
                <th class="p-2">سعر الصرف المسجل</th>
                <th class="p-2">بالدولار</th>
                <th class="p-2">بـ {{ $baseCurrency }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($monthlySummary as $ms)
                <tr>
                    <td class="p-2 font-bold">{{ $ms['month_key'] }}</td>
                    <td class="p-2">{{ $ms['count'] }}</td>
                    <td class="p-2 font-bold">
                        @foreach($ms['by_currency'] as $cur => $sum)
                            <span class="ml-2">{{ number_format((float)$sum, 2) }} {{ $cur }}</span>
                        @endforeach
                    </td>
                    <td class="p-2">
                        @foreach($ms['rates_by_currency'] as $cur => $rate)
                            <span class="ml-2">1 {{ $cur }} = {{ number_format((float)$rate, 4) }}</span>
                        @endforeach
                    </td>
                    <td class="p-2">${{ number_format((float)$ms['total_usd'], 2) }}</td>
                    <td class="p-2 font-bold">{{ number_format((float)$ms['total_base'], 2) }} {{ $baseCurrency }}</td>
                    
                </tr>

            @endforeach
        </tbody>
    </table>

    <h2 class="font-bold text-sm mb-2">التفصيل الكامل للحوالات</h2>
    <table class="w-full text-xs text-right border-collapse">
        <thead>
            <tr class="border-b-2 border-slate-300 bg-slate-100">
                <th class="p-2">التاريخ</th>
                <th class="p-2">المرسل</th>
                <th class="p-2">المبلغ</th>
                <th class="p-2">سعر الصرف</th>
                <th class="p-2">بالدولار</th>
                <th class="p-2">بـ {{ $baseCurrency }}</th>
                <th class="p-2">ملاحظات</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($transfers as $t)
                <tr>
                    <td class="p-2">{{ $t->received_at->format('Y-m-d') }}</td>
                    <td class="p-2 font-semibold">{{ $t->sender_name }}</td>
                    <td class="p-2 font-bold">{{ number_format((float)$t->amount, 2) }} {{ $t->currency }}</td>
                    <td class="p-2">{{ number_format((float)$t->exchange_rate_to_base, 4) }}</td>
                    <td class="p-2">${{ number_format((float)$t->amount_usd, 2) }}</td>
                    <td class="p-2 font-bold">{{ number_format((float)$t->amount_base, 2) }} {{ $baseCurrency }}</td>
                    <td class="p-2">
                        {{ $t->notes ?: '-' }}
                        @if($t->proof_image_path)
                            <a href="{{ asset('storage/' . $t->proof_image_path) }}" target="_blank" class="mr-1 text-sky-700 underline font-bold">📎 إثبات</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <x-report-qr-footer :title="'تقرير حوالات الأهل — ' . ($selectedMonth ?: 'كل الشهور')" />
</body>
</html>
