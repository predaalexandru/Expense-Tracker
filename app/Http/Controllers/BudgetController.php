<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Http\Requests\ListBudgetsRequest;
use App\Http\Requests\StoreBudgetRequest;
use App\Http\Requests\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use App\Support\BudgetNotificationEvaluator;
use App\Support\BudgetSpendingCalculator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(ListBudgetsRequest $request, BudgetSpendingCalculator $calculator): View
    {
        Gate::authorize('viewAny', Budget::class);
        $filters = $request->validated();
        $budgets = $request->user()->budgets()
            ->with('category')
            ->when(isset($filters['period']) && $filters['period'] !== '', fn ($query) => $query->where('period_start', $filters['period'].'-01'))
            ->when(isset($filters['category_id']) && $filters['category_id'] !== '', fn ($query) => $query->where('category_id', $filters['category_id']))
            ->orderByDesc('period_start')
            ->orderBy('category_id')
            ->paginate(25)
            ->withQueryString();

        $summaries = $calculator->summarizeMany($budgets);

        return view('budgets.index', [
            'budgets' => $budgets,
            'summaries' => $summaries,
            'categories' => $request->user()->categories()->where('category_type', CategoryType::Expense->value)->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Budget::class);

        return view('budgets.create', [
            'budget' => null,
            'categories' => $this->expenseCategories($request),
            'currencies' => config('currencies.supported'),
            'periodStart' => now()->startOfMonth()->toDateString(),
            'periodEnd' => now()->endOfMonth()->toDateString(),
        ]);
    }

    public function store(StoreBudgetRequest $request, BudgetNotificationEvaluator $notifications): RedirectResponse
    {
        $budget = DB::transaction(function () use ($request, $notifications): Budget {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $budget = $user->budgets()->create($request->validated());
            $notifications->evaluateBudget($budget);

            return $budget;
        }, attempts: 3);

        return redirect()->route('budgets.show', $budget)->with('status', 'budget-created');
    }

    public function show(Request $request, string $budget, BudgetSpendingCalculator $calculator): View
    {
        $budget = $request->user()->budgets()->with('category')->findOrFail($budget);
        Gate::authorize('view', $budget);

        return view('budgets.show', ['budget' => $budget, 'summary' => $calculator->summarize($budget)]);
    }

    public function edit(Request $request, string $budget): View
    {
        $budget = $request->user()->budgets()->with('category')->findOrFail($budget);
        Gate::authorize('update', $budget);

        return view('budgets.edit', [
            'budget' => $budget,
            'categories' => $this->expenseCategories($request),
            'currencies' => config('currencies.supported'),
            'periodStart' => $budget->period_start->format('Y-m-d'),
            'periodEnd' => $budget->period_end->format('Y-m-d'),
        ]);
    }

    public function update(UpdateBudgetRequest $request, string $budget, BudgetNotificationEvaluator $notifications): RedirectResponse
    {
        $budget = $request->user()->budgets()->findOrFail($budget);
        Gate::authorize('update', $budget);
        DB::transaction(function () use ($budget, $request, $notifications): void {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $lockedBudget = Budget::query()->where('user_id', $budget->user_id)->whereKey($budget->id)->lockForUpdate()->firstOrFail();
            $attributes = $request->validated();
            $relevantFields = ['category_id', 'currency', 'period_start', 'period_end', 'amount_limit'];
            $hasRelevantChanges = false;

            foreach ($relevantFields as $field) {
                if ((string) $lockedBudget->getRawOriginal($field) !== (string) ($attributes[$field] ?? $lockedBudget->getRawOriginal($field))) {
                    $hasRelevantChanges = true;
                    break;
                }
            }

            $lockedBudget->update($attributes);

            if ($hasRelevantChanges) {
                $lockedBudget->notificationStates()->delete();
            }

            $notifications->evaluateBudget($lockedBudget);
        }, attempts: 3);

        return redirect()->route('budgets.show', $budget)->with('status', 'budget-updated');
    }

    public function destroy(Request $request, string $budget): RedirectResponse
    {
        $budget = $request->user()->budgets()->findOrFail($budget);
        Gate::authorize('delete', $budget);
        DB::transaction(function () use ($request, $budget): void {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            Budget::query()->where('user_id', $budget->user_id)->whereKey($budget->id)->lockForUpdate()->firstOrFail()->delete();
        }, attempts: 3);

        return redirect()->route('budgets.index')->with('status', 'budget-deleted');
    }

    /** @return Collection<int, Category> */
    private function expenseCategories(Request $request): Collection
    {
        return $request->user()->categories()
            ->where('category_type', CategoryType::Expense->value)
            ->orderBy('name')
            ->get();
    }
}
