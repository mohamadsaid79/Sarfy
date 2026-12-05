<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'currency',
        'balance',
        'weighted_avg_rate_to_usd',
        'description',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'weighted_avg_rate_to_usd' => 'decimal:8',
            'is_default' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
