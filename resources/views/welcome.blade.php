<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sarfy - إدارة مصاريفك بذكاء</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>body { font-family: 'Cairo', sans-serif; }</style>
</head>
<body class="bg-slate-950 text-white antialiased min-h-screen flex flex-col justify-between selection:bg-indigo-500 selection:text-white">
    
    <!-- خلفية جمالية خفيفة -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[600px] h-[600px] rounded-full bg-indigo-600/10 blur-3xl"></div>
    </div>

    <div class="max-w-6xl w-full mx-auto px-6 py-6">
        <!-- الهيدر -->
        <header class="flex items-center justify-between py-2">
            <a href="/" class="flex items-center gap-3 group">
                
                <span class="font-extrabold text-2xl tracking-wide bg-gradient-to-l from-white to-slate-300 bg-clip-text text-transparent">
                    Sarfy
                </span>
            </a>

            <div class="flex items-center gap-3">
                <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-300 hover:text-white hover:bg-slate-900 transition">
                    تسجيل الدخول
                </a>
                <a href="{{ route('register') }}" class="px-5 py-2.5 rounded-xl text-sm font-bold bg-indigo-600 hover:bg-indigo-500 shadow-lg shadow-indigo-600/25 transition">
                    ابدأ مجاناً
                </a>
            </div>
        </header>

        <!-- القسم الرئيسي (Hero Section) -->
        <main class="mt-16 sm:mt-24 text-center max-w-3xl mx-auto flex flex-col items-center">
            
            <!-- اللوجو الكبير الدائري -->
            <div class="relative mb-8">
                <div class="absolute inset-0 rounded-full bg-indigo-500/25 blur-xl animate-pulse"></div>
                <div class="relative w-28 h-28 sm:w-32 sm:h-32 rounded-full overflow-hidden ring-4 ring-slate-800/80 shadow-2xl shadow-indigo-500/30 mx-auto">
                    <img src="{{ asset('images/logo.ico') }}" alt="Sarfy Logo" class="w-full h-full object-cover scale-125">
                </div>
            </div>

            <!-- العنوان الرئيسي -->
            <h1 class="text-4xl sm:text-6xl font-extrabold leading-tight tracking-tight">
                سجّل مصاريفك في <span class="text-transparent bg-clip-text bg-gradient-to-l from-indigo-400 to-cyan-400">ثوانٍ</span>
            </h1>

            <!-- الوصف -->
            <p class="mt-6 text-slate-400 text-lg sm:text-xl leading-relaxed max-w-xl mx-auto">
                تحكّم في ميزانيتك اليومية، وتابع نفقاتك ومدخراتك بكل سهولة ووضوح من مكان واحد.
            </p>

            <!-- أزرار الإجراءات -->
            <div class="mt-10 flex flex-col sm:flex-row justify-center gap-4 w-full sm:w-auto">
                <a href="{{ route('register') }}" class="px-8 py-4 rounded-2xl font-bold text-base bg-indigo-600 hover:bg-indigo-500 shadow-xl shadow-indigo-600/30 hover:-translate-y-0.5 transition duration-200">
                    أنشئ حسابك الآن
                </a>
                <a href="{{ route('login') }}" class="px-8 py-4 rounded-2xl font-bold text-base bg-slate-900 border border-slate-800 hover:bg-slate-800 hover:border-slate-700 transition duration-200">
                    دخول الحساب
                </a>
            </div>
        </main>
    </div>

    <!-- فوتر بسيط -->
    <footer class="py-6 text-center text-slate-500 text-sm">
        &copy; {{ date('Y') }} Sarfy

        <div style="text-align: center; margin-top: 20px;">
            
											<p style="color: #666; font-size: 14px; margin: 5px 0;">
												Made with ❤️ by <a href="https://moshelmy.xo.je/?ref=srafy" style="color: #007bff; text-decoration: none; font-weight: bold;" target="_blank">moshelmy</a>
                                        
											</p>
										</div>
    </footer>

</body>
</html>