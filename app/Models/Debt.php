<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Debt extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'wallet_id',
        'type',
        'person_name',
        'amount',
        'paid_amount',
        'currency',
        'occurred_at',
        'due_date',
        'status',
        'settled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'occurred_at' => 'date',
            'due_date' => 'date',
            'settled_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function remainingAmount(): float
    {
        return max(0, round((float) $this->amount - (float) $this->paid_amount, 2));
    }

    public function isLent(): bool
    {
        return $this->type === 'lent';
    }

    public function isBorrowed(): bool
    {
        return $this->type === 'borrowed';
    }
}
