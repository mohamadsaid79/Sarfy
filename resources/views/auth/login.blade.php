<x-guest-layout>
    <div class="mb-5 text-center">
        <h1 class="text-xl font-extrabold text-slate-900">تسجيل الدخول</h1>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 mb-1">كلمة المرور</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between text-xs">
            <label for="remember_me" class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>خليك فكرني</span>
            </label>

            @if (Route::has('password.request'))
                <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('password.request') }}">
                    نسيت كلمة المرور؟
                </a>
            @endif
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
            دخول
        </button>

        <div class="pt-3 border-t border-slate-100 text-center text-xs text-slate-600">
           مش عندك حساب ؟
            <a href="{{ route('register') }}" class="font-bold text-indigo-600 hover:underline"> حساب جديد</a>
        </div>
    </form>
</x-guest-layout>
