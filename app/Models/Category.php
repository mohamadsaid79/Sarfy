<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'name',
        'icon',
        'color',
        'monthly_budget',
        'is_quick_reply',
    ];

    protected function casts(): array
    {
        return [
            'monthly_budget' => 'decimal:2',
            'is_quick_reply' => 'boolean',
        ];
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
