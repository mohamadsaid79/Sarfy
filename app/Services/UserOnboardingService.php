<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Scopes\UserScope;
use App\Models\User;
use App\Models\Wallet;

class UserOnboardingService
{
    public const DEFAULT_CATEGORIES = [
        ['name' => 'اكل او مطعم', 'icon' => '🍽️', 'color' => '#f97316', 'is_quick_reply' => true],
        ['name' => 'مواصلات', 'icon' => '🚕', 'color' => '#3b82f6', 'is_quick_reply' => true],
        ['name' => 'فواتير واشتراكات', 'icon' => '🧾', 'color' => '#8b5cf6', 'is_quick_reply' => true],
        ['name' => 'تسوق', 'icon' => '🛍️', 'color' => '#ec4899', 'is_quick_reply' => true],
        ['name' => 'علاج او كشف', 'icon' => '💊', 'color' => '#10b981', 'is_quick_reply' => false],
        ['name' => 'العاب', 'icon' => '🎮', 'color' => '#eab308', 'is_quick_reply' => false],
        ['name' => 'أخرى', 'icon' => '💸', 'color' => '#64748b', 'is_quick_reply' => true],
    ];

    public function setupDefaultsForUser(User $user): void
    {
        if (Category::withoutGlobalScope(UserScope::class)->where('user_id', $user->id)->doesntExist()) {
            foreach (self::DEFAULT_CATEGORIES as $cat) {
                Category::withoutGlobalScope(UserScope::class)->create([
                    'user_id' => $user->id,
                    ...$cat,
                ]);
            }
        }

        if (Wallet::withoutGlobalScope(UserScope::class)->where('user_id', $user->id)->doesntExist()) {
            Wallet::withoutGlobalScope(UserScope::class)->create([
                'user_id' => $user->id,
                'name' => 'المحفظة الرئيسية',
                'type' => 'cash',
                'currency' => $user->base_currency ?: 'TRY',
                'balance' => 0,
                'is_default' => true,
            ]);
        }
    }
}
