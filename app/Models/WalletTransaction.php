<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'wallet_id',
        'type',
        'amount',
        'currency',
        'balance_after',
        'exchange_rate_to_usd',
        'is_usd_source',
        'usd_amount',
        'related_wallet_id',
        'expense_id',
        'description',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'exchange_rate_to_usd' => 'decimal:8',
            'is_usd_source' => 'boolean',
            'usd_amount' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function relatedWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'related_wallet_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }
}
