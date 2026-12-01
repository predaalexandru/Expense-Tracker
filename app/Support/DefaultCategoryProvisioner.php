<?php

namespace App\Support;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class DefaultCategoryProvisioner
{
    public function provisionFor(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $categoriesByKey = [];

            foreach (config('categories.defaults', []) as $definition) {
                $parent = $definition['parent'] === null
                    ? null
                    : ($categoriesByKey[$definition['parent']] ?? null);

                if ($definition['parent'] !== null && ! $parent instanceof Category) {
                    throw new LogicException("Default category parent [{$definition['parent']}] must precede its child.");
                }

                $category = Category::query()->firstOrCreate(
                    ['user_id' => $user->id, 'default_key' => $definition['key']],
                    [
                        'name' => $definition['name'],
                        'category_type' => CategoryType::from($definition['type']),
                        'parent_id' => $parent?->id,
                        'color' => $definition['color'],
                        'icon' => $definition['icon'],
                        'is_default' => true,
                    ],
                );

                $categoriesByKey[$definition['key']] = $category;
            }
        });
    }
}
