<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = [
        'currency',
        'rate_to_usd',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'rate_to_usd' => 'decimal:8',
            'fetched_at' => 'datetime',
        ];
    }
}
