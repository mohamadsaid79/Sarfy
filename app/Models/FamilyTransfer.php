<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyTransfer extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'wallet_id',
        'wallet_transaction_id',
        'sender_name',
        'amount',
        'currency',
        'exchange_rate_to_base',
        'amount_base',
        'exchange_rate_to_usd',
        'amount_usd',
        'month_key',
        'received_at',
        'deposit_to_wallet',
        'notes',
        'proof_image_path',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'exchange_rate_to_base' => 'decimal:6',
            'amount_base' => 'decimal:2',
            'exchange_rate_to_usd' => 'decimal:8',
            'amount_usd' => 'decimal:4',
            'received_at' => 'date',
            'deposit_to_wallet' => 'boolean',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}
