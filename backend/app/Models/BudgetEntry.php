<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'budget_week_id',
        'entry_date',
        'type',
        'description',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function budgetWeek(): BelongsTo
    {
        return $this->belongsTo(BudgetWeek::class);
    }
}
