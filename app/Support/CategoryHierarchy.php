<?php

namespace App\Support;

use App\Models\Category;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CategoryHierarchy
{
    public function assertCanMove(Category $category, ?int $parentId, User $user): void
    {
        if ((int) $category->user_id !== (int) $user->id) {
            throw ValidationException::withMessages(['parent_id' => 'Categoria nu aparține utilizatorului autentificat.']);
        }

        if ($parentId === null) {
            return;
        }

        if ($parentId === $category->id) {
            throw ValidationException::withMessages(['parent_id' => 'O categorie nu poate fi propriul părinte.']);
        }

        $visited = [];
        $parent = Category::query()
            ->where('user_id', $user->id)
            ->where('category_type', $category->category_type->value)
            ->find($parentId);

        if ($parent === null) {
            throw ValidationException::withMessages(['parent_id' => 'Categoria părinte trebuie să aparțină aceluiași utilizator și să aibă același tip.']);
        }

        while ($parent !== null) {
            if ($parent->id === $category->id || isset($visited[$parent->id])) {
                throw ValidationException::withMessages(['parent_id' => 'Mutarea ar crea o ierarhie circulară.']);
            }

            $visited[$parent->id] = true;
            if ($parent->parent_id === null) {
                $parent = null;

                continue;
            }

            $parent = Category::query()
                ->where('user_id', $user->id)
                ->where('category_type', $category->category_type->value)
                ->find($parent->parent_id);

            if ($parent === null) {
                throw ValidationException::withMessages(['parent_id' => 'Ierarhia existentă conține un părinte invalid.']);
            }
        }
    }
}
