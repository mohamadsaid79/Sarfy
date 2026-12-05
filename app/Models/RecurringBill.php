<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringBill extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'wallet_id',
        'category_id',
        'title',
        'amount',
        'currency',
        'frequency',
        'next_due_date',
        'auto_record',
        'is_active',
        'last_processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'next_due_date' => 'date',
            'auto_record' => 'boolean',
            'is_active' => 'boolean',
            'last_processed_at' => 'datetime',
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

    public function advanceDueDate(): void
    {
        $nextDate = match ($this->frequency) {
            'weekly' => $this->next_due_date->copy()->addWeek(),
            'yearly' => $this->next_due_date->copy()->addYear(),
            default => $this->next_due_date->copy()->addMonth(),
        };

        $this->forceFill([
            'next_due_date' => $nextDate,
            'last_processed_at' => now(),
        ])->save();
    }

    public static function findMatchingForDescription(User $user, ?string $description): ?self
    {
        $desc = trim((string) $description);
        if ($desc === '' || mb_strlen($desc) < 2) {
            return null;
        }

        $bills = self::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        foreach ($bills as $bill) {
            $title = trim((string) $bill->title);
            if ($title === '') {
                continue;
            }
            if (mb_stripos($desc, $title) !== false || mb_stripos($title, $desc) !== false) {
                return $bill;
            }
        }

        return null;
    }
}
