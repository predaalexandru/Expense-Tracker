<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'budget_id', 'alert_type', 'is_active', 'crossed_at'])]
class BudgetNotificationState extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'crossed_at' => 'immutable_datetime'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
