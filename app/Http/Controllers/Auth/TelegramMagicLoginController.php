<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\TelegramLoginToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class TelegramMagicLoginController extends Controller
{
    public function __invoke(string $token): RedirectResponse
    {
        $record = TelegramLoginToken::where('token', $token)->first();

        if (!$record || !$record->isValid()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'رابط الدخول غير صالح أو منتهي الصلاحية.']);
        }

        $record->forceFill(['used_at' => now()])->save();

        Auth::login($record->user);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
