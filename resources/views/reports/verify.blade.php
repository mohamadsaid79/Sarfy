<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>التحقق من التقرير | صرفي</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Cairo', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm max-w-md w-full p-6 space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-extrabold">✓</span>
            <div>
                <h1 class="font-extrabold text-lg text-slate-900">تقرير موثق </h1>
            </div>
        </div>

        <div class="bg-slate-50 rounded-xl p-4 space-y-2 text-sm border border-slate-100">
            <div><strong>النظام:</strong> Sarfy</div>
            <div><strong>التقرير:</strong> {{ $title }}</div>
            @if($owner)
                <div><strong>صاحب الحساب:</strong> {{ $owner }}</div>
            @endif
            @if($issued)
                <div><strong>تاريخ الإصدار:</strong> {{ $issued }}</div>
            @endif
            
        </div>

        <a href="{{ $reportUrl }}" class="block w-full text-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
            فتح رابط التقرير في Sarfy
        </a>
         <div style="text-align: center; margin-top: 20px;">
            
											<p style="color: #666; font-size: 14px; margin: 5px 0;">
												Made with ❤️ by <a href="https://moshelmy.xo.je/?ref=srafy" style="color: #007bff; text-decoration: none; font-weight: bold;" target="_blank">moshelmy</a>
                                        
											</p>
										</div>
    </div>
    
</body>

</html>
