@props(['title' => 'تقرير مالي'])

@php
    $tz = auth()->user()?->timezone ?: 'UTC';
    $generatedAt = now()->timezone($tz)->format('Y-m-d H:i');
    $systemName = 'Sarfy';
    $developerName = ' moshelmy';
    $verifyUrl = \Illuminate\Support\Facades\URL::signedRoute('reports.verify', [
        'title' => $title,
        'issued' => $generatedAt,
        'user' => auth()->user()?->name ?? 'مستخدم',
        'url' => request()->fullUrl(),
    ]);
    $qrDataUri = (new \chillerlan\QRCode\QRCode())->render($verifyUrl);
@endphp

<div class="mt-8 pt-5 border-t-2 border-slate-200 flex flex-wrap items-center justify-between gap-4 bg-slate-50 rounded-2xl p-4">
    <div class="space-y-1 text-xs text-slate-700">
        <div class="font-extrabold text-sm text-slate-900">✓موثوق</div>
        <div><strong> صادر من :</strong> {{ $systemName }}</div>
        <div><strong>تاريخ ووقت الإصدار:</strong> {{ $generatedAt }}</div>
        <div class="pt-1">
            <a href="{{ $verifyUrl }}" target="_blank" class="text-indigo-600 font-bold hover:underline">🔗 رابط التحقق من التقرير</a>
        </div>
    </div>

    <div class="flex flex-col items-center">
        <img src="{{ $qrDataUri }}" alt="QR للتحقق من التقرير" class="w-24 h-24 rounded-lg border border-slate-200 bg-white p-1" />
        <span class="mt-1 text-[10px] text-slate-500 font-semibold">امسح للتحقق</span>
    </div>
</div>
<div style="text-align: center; margin-top: 20px;">
                <p>
                                            </p>
											<p style="color: #666; font-size: 14px; margin: 5px 0;">
												Made with ❤️ by <a href="https://moshelmy.xo.je/?ref=Sarfy" style="color: #007bff; text-decoration: none; font-weight: bold;" target="_blank">moshelmy</a>
                                        
											</p>
										</div>
        </div>
