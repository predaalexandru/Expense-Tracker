<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Support\CategoryHierarchy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);
        $categories = $request->user()->categories()->with('children')->whereNull('parent_id')->orderBy('category_type')->orderBy('name')->get();

        return view('categories.index', compact('categories'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Category::class);

        return view('categories.create', ['categoryTypes' => CategoryType::cases(), 'parents' => $request->user()->categories()->orderBy('name')->get(), 'category' => null]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $request->user()->categories()->create($request->validated());

        return redirect()->route('categories.index')->with('status', 'category-created');
    }

    public function edit(Request $request, string $category): View
    {
        $category = $request->user()->categories()->findOrFail($category);
        Gate::authorize('update', $category);

        return view('categories.edit', [
            'categoryTypes' => CategoryType::cases(),
            'parents' => $request->user()->categories()->where('category_type', $category->category_type->value)->where('id', '<>', $category->id)->orderBy('name')->get(),
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, string $category, CategoryHierarchy $hierarchy): RedirectResponse
    {
        $category = $request->user()->categories()->findOrFail($category);
        Gate::authorize('update', $category);
        $data = $request->validated();

        DB::transaction(function () use ($category, $data, $hierarchy, $request): void {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $hierarchy->assertCanMove($category, isset($data['parent_id']) ? (int) $data['parent_id'] : null, $request->user());
            $category->update($data);
        });

        return redirect()->route('categories.index')->with('status', 'category-updated');
    }
}
