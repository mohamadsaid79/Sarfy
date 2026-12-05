<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsGoal extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'wallet_id',
        'title',
        'target_amount',
        'saved_amount',
        'currency',
        'target_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'saved_amount' => 'decimal:2',
            'target_date' => 'date',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function progressPercent(): float
    {
        $target = (float) $this->target_amount;
        if ($target <= 0) {
            return 0;
        }
        return min(100, round(((float) $this->saved_amount / $target) * 100, 1));
    }

    public function remainingAmount(): float
    {
        return max(0, round((float) $this->target_amount - (float) $this->saved_amount, 2));
    }
}
