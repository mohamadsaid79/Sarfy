<x-guest-layout>
    <div class="mb-5 text-center">
        <h1 class="text-xl font-extrabold text-slate-900">إنشاء حساب جديد</h1>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs font-bold text-slate-700 mb-1">الاسم الكامل</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="base_currency" class="block text-xs font-bold text-slate-700 mb-1">العملة الأساسية</label>
                <select id="base_currency" name="base_currency" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach(\App\Services\ExchangeRateService::POPULAR_CURRENCIES as $code => $label)
                        <option value="{{ $code }}" @selected(old('base_currency', 'TRY') === $code)>{{ $code }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="timezone" class="block text-xs font-bold text-slate-700 mb-1">المنطقة الزمنية</label>
                <select id="timezone" name="timezone" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="Europe/Istanbul" @selected(old('timezone') === 'Europe/Istanbul')>istanbul</option>
                    <option value="Africa/Cairo" @selected(old('timezone') === 'Africa/Cairo')>Cairo</option>
                    <option value="UTC" @selected(old('timezone') === 'UTC')>UTC</option>
                </select>
            </div>
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 mb-1">كلمة المرور</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1">تأكيد كلمة المرور</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
            إنشاء الحساب
        </button>

        <div class="pt-3 border-t border-slate-100 text-center text-xs text-slate-600">
           عندي حساب 
            <a href="{{ route('login') }}" class="font-bold text-indigo-600 hover:underline">تسجيل الدخول</a>
        </div>
    </form>
</x-guest-layout>
