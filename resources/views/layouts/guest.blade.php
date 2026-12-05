<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Sarfy') }}</title>

        <!-- Fonts: Cairo -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            body { font-family: 'Cairo', sans-serif; }
        </style>
    </head>
    <body class="font-sans text-slate-900 antialiased bg-slate-950">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8">
            <div class="mb-6 text-center">
                <a href="/" class="inline-flex items-center gap-3 text-white">
                    
                    <div class="text-right">
                        <div class="font-extrabold text-2xl leading-none"> Sarfy</div>
                    </div>
                </a>
            </div>

            <div class="w-full sm:max-w-md px-6 py-7 bg-white shadow-xl rounded-2xl border border-slate-200">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
