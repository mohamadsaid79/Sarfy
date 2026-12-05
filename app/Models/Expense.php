<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'wallet_id',
        'category_id',
        'amount',
        'currency',
        'exchange_rate_to_usd',
        'amount_usd',
        'exchange_rate_to_base',
        'base_currency',
        'amount_base',
        'is_manual_rate',
        'description',
        'source',
        'receipt_path',
        'spent_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'exchange_rate_to_usd' => 'decimal:8',
            'amount_usd' => 'decimal:4',
            'exchange_rate_to_base' => 'decimal:8',
            'amount_base' => 'decimal:2',
            'is_manual_rate' => 'boolean',
            'spent_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
