<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'base_currency',
        'active_currencies',
        'timezone',
        'telegram_chat_id',
        'telegram_username',
        'telegram_link_token',
        'telegram_link_expires_at',
        'monthly_budget',
        'burn_rate_alert_sent_month',
        'plan',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active_currencies' => 'array',
            'telegram_link_expires_at' => 'datetime',
            'monthly_budget' => 'decimal:2',
        ];
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function recurringBills(): HasMany
    {
        return $this->hasMany(RecurringBill::class);
    }

    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    public function telegramLoginTokens(): HasMany
    {
        return $this->hasMany(TelegramLoginToken::class);
    }

    public function isPro(): bool
    {
        return $this->plan === 'pro';
    }

    public function getActiveCurrenciesList(): array
    {
        $currencies = $this->active_currencies;
        if (empty($currencies) || !is_array($currencies)) {
            $currencies = array_values(array_unique([$this->base_currency ?: 'TRY', 'USD']));
        }

        return array_values(array_unique(array_map('strtoupper', $currencies)));
    }

    public function nowInTimezone(): Carbon
    {
        return Carbon::now($this->timezone ?: 'UTC');
    }

    public function defaultWallet(): ?Wallet
    {
        return $this->wallets()->where('is_default', true)->first()
            ?? $this->wallets()->first();
    }
}
