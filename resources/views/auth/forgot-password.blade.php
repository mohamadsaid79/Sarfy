<x-guest-layout>
    <div class="mb-4 text-center">
        <h1 class="text-xl font-extrabold text-slate-900">استعادة كلمة المرور</h1>
    </div>

    <div class="mb-4 text-xs text-slate-600 leading-relaxed">
        اكتب البريد و هنبعتلك رساله فيها طلب التغير
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
            إرسال رابط الاستعادة
        </button>
    </form>
</x-guest-layout>
