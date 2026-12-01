<?php

namespace App\Models;

use App\Enums\CategoryType;
use App\Support\CategoryHierarchy;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable(['user_id', 'name', 'category_type', 'parent_id', 'color', 'icon', 'is_default', 'default_key'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            if ($category->parent_id === null) {
                return;
            }

            $user = User::query()->find($category->user_id);

            if ($user === null) {
                throw ValidationException::withMessages(['parent_id' => 'Categoria trebuie să aparțină unui utilizator valid.']);
            }

            app(CategoryHierarchy::class)->assertCanMove(
                $category,
                (int) $category->parent_id,
                $user,
            );
        });
    }

    protected function casts(): array
    {
        return [
            'category_type' => CategoryType::class,
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function recurringTransactions(): HasMany
    {
        return $this->hasMany(RecurringTransaction::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }
}
