<?php

namespace App\Models;

use App\Enums\RecurrenceFrequency;
use App\Enums\TransactionType;
use Database\Factories\RecurringTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['account_id', 'category_id', 'transaction_type', 'amount', 'frequency', 'interval', 'start_date', 'end_date', 'next_execution_date', 'description', 'notes', 'is_active'])]
class RecurringTransaction extends Model
{
    /** @use HasFactory<RecurringTransactionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'transaction_type' => TransactionType::class,
            'frequency' => RecurrenceFrequency::class,
            'amount' => 'decimal:4',
            'interval' => 'integer',
            'start_date' => 'immutable_date:Y-m-d',
            'end_date' => 'immutable_date:Y-m-d',
            'next_execution_date' => 'immutable_date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeEligibleForExecutionOn(Builder $query, string $localDate): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('start_date', '<=', $localDate)
            ->where('next_execution_date', '<=', $localDate)
            ->where(fn (Builder $query): Builder => $query->whereNull('end_date')->orWhereColumn('next_execution_date', '<=', 'end_date'));
    }
}
