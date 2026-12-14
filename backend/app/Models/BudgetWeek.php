<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetWeek extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'week_start',
        'starting_cash',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'starting_cash' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function budgetEntries(): HasMany
    {
        return $this->hasMany(BudgetEntry::class);
    }
}
