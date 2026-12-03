<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\RecurrenceFrequency;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\BudgetExceeded;
use App\Notifications\BudgetThresholdReached;
use App\Notifications\RecurringTransactionsGenerated;
use App\Support\RecurringTransactionGenerator;
use App\Support\UserDeletionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_budget_notifications_fire_at_exact_threshold_boundaries_once_per_crossing(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        [$user, $account, $category, $budget] = $this->makeBudgetSetup();

        $first = $this->createExpense($user, $account, $category, '80.00');
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id, 'type' => BudgetThresholdReached::class]);

        $second = $this->createExpense($user, $account, $category, '20.00');
        $this->assertDatabaseCount('notifications', 1);

        $third = $this->createExpense($user, $account, $category, '0.01');
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id, 'type' => BudgetExceeded::class]);

        $this->put(route('transactions.update', $third), [
            'account_id' => $account->id,
            'category_id' => $category->id,
            'transaction_type' => 'expense',
            'amount' => '0.00',
            'transaction_date' => '2026-11-15',
        ])->assertSessionHasErrors('amount');
        $this->assertSame(2, $user->notifications()->count());
        $this->assertSame(2, $budget->notificationStates()->count());
        $this->assertModelExists($first);
        $this->assertModelExists($second);
    }

    public function test_disabled_budget_notifications_track_state_without_sending_retroactive_alerts(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        [$user, $account, $category] = $this->makeBudgetSetup(['notifications_budget_enabled' => false]);
        $this->createExpense($user, $account, $category, '80.00');

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseHas('budget_notification_states', ['user_id' => $user->id, 'alert_type' => 'threshold_80', 'is_active' => true]);

        $this->actingAs($user)->patch(route('profile.notification-preferences.update'), [
            'notifications_budget_enabled' => '1',
        ])->assertRedirect();
        $this->createExpense($user, $account, $category, '1.00');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_direct_jump_over_both_budget_thresholds_sends_only_the_exceeded_notification(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        [$user, $account, $category] = $this->makeBudgetSetup();

        $this->createExpense($user, $account, $category, '101.00');

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame(1, $user->notifications()->where('type', BudgetExceeded::class)->count());
        $this->assertSame(0, $user->notifications()->where('type', BudgetThresholdReached::class)->count());
        $this->assertDatabaseHas('budget_notification_states', ['user_id' => $user->id, 'alert_type' => 'threshold_80', 'is_active' => true]);
    }

    public function test_budget_changes_rearm_old_category_and_evaluate_new_category_account_and_period(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        [$user, $account, $categoryA] = $this->makeBudgetSetup();
        $categoryB = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $eurAccount = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $budgetB = Budget::factory()->for($user)->create([
            'category_id' => $categoryB->id,
            'currency' => 'RON',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'amount_limit' => '100.0000',
        ]);
        $transaction = $this->createExpense($user, $account, $categoryA, '80.00');

        $this->updateExpense($user, $transaction, $account, $categoryB, '80.00');
        $this->assertDatabaseHas('budget_notification_states', ['budget_id' => $budgetB->id, 'alert_type' => 'threshold_80', 'is_active' => true]);
        $this->assertDatabaseHas('budget_notification_states', ['alert_type' => 'threshold_80', 'is_active' => false]);

        $this->updateExpense($user, $transaction, $eurAccount, $categoryB, '80.00');
        $this->assertDatabaseHas('budget_notification_states', ['budget_id' => $budgetB->id, 'alert_type' => 'threshold_80', 'is_active' => false]);
        $this->assertSame(2, $user->notifications()->where('type', BudgetThresholdReached::class)->count());
    }

    public function test_budget_creation_evaluates_current_month_but_not_closed_months(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $this->createExpense($user, $account, $category, '80.00');
        $this->assertDatabaseCount('notifications', 0);

        $currentInput = [
            'category_id' => $category->id,
            'currency' => 'RON',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'amount_limit' => '100.00',
        ];
        $this->actingAs($user)->post(route('budgets.store'), $currentInput)->assertRedirect();
        $this->assertDatabaseCount('notifications', 1);

        $previousCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $previousInput = [
            'category_id' => $previousCategory->id,
            'currency' => 'RON',
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'amount_limit' => '50.00',
        ];
        $user->transactions()->create([
            'account_id' => $account->id,
            'category_id' => $previousCategory->id,
            'transaction_type' => 'expense',
            'amount' => '100.00',
            'transaction_date' => '2026-10-10',
        ]);

        $this->actingAs($user)->post(route('budgets.store'), $previousInput)->assertRedirect();
        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_budget_alert_uses_only_expenses_of_exact_category_and_account_currency(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $ronAccount = Account::factory()->for($user)->create(['currency' => 'RON']);
        $eurAccount = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $parent = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $child = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense, 'parent_id' => $parent->id]);
        $income = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $budget = Budget::factory()->for($user)->create([
            'category_id' => $parent->id,
            'currency' => 'RON',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'amount_limit' => '100.0000',
        ]);

        $this->createExpense($user, $ronAccount, $child, '100.00');
        $this->createExpense($user, $eurAccount, $parent, '100.00');
        $this->actingAs($user)->post(route('transactions.store'), [
            'account_id' => $ronAccount->id,
            'category_id' => $income->id,
            'transaction_type' => 'income',
            'amount' => '100.00',
            'transaction_date' => '2026-11-15',
        ])->assertRedirect();
        $this->assertSame(0, $user->notifications()->count());

        $this->createExpense($user, $ronAccount, $parent, '80.00');
        $this->assertSame(1, $user->notifications()->count());
        $this->assertDatabaseHas('budget_notification_states', ['budget_id' => $budget->id, 'alert_type' => 'threshold_80', 'is_active' => true]);
    }

    public function test_budget_thresholds_rearm_and_can_notify_again_after_spending_falls_below_them(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        [$user, $account, $category] = $this->makeBudgetSetup();
        $transaction = $this->createExpense($user, $account, $category, '80.00');
        $this->updateExpense($user, $transaction, $account, $category, '79.00');
        $this->assertDatabaseHas('budget_notification_states', ['user_id' => $user->id, 'alert_type' => 'threshold_80', 'is_active' => false]);

        $this->updateExpense($user, $transaction, $account, $category, '80.00');
        $this->assertSame(2, $user->notifications()->where('type', BudgetThresholdReached::class)->count());
        $this->updateExpense($user, $transaction, $account, $category, '100.00');
        $this->assertSame(0, $user->notifications()->where('type', BudgetExceeded::class)->count());

        $this->updateExpense($user, $transaction, $account, $category, '100.01');
        $this->assertSame(1, $user->notifications()->where('type', BudgetExceeded::class)->count());
        $this->updateExpense($user, $transaction, $account, $category, '100.00');
        $this->updateExpense($user, $transaction, $account, $category, '100.01');
        $this->assertSame(2, $user->notifications()->where('type', BudgetExceeded::class)->count());
    }

    public function test_preferences_are_independent_default_active_and_owner_scoped(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->assertTrue($user->notifications_budget_enabled);
        $this->assertTrue($user->notifications_recurring_enabled);

        $this->actingAs($user)->patch(route('profile.notification-preferences.update'), [
            'notifications_budget_enabled' => '0',
        ])->assertRedirect();
        $user->refresh();
        $this->assertFalse($user->notifications_budget_enabled);
        $this->assertTrue($user->notifications_recurring_enabled);
        $this->assertTrue($otherUser->fresh()->notifications_budget_enabled);
        $this->assertTrue($otherUser->fresh()->notifications_recurring_enabled);
    }

    public function test_budget_write_rolls_back_transaction_state_and_notification_if_notification_insert_fails(): void
    {
        $this->travelTo('2026-11-15 12:00:00 UTC');
        [$user, $account, $category] = $this->makeBudgetSetup();
        $cleanupFailureInjector = null;

        try {
            $cleanupFailureInjector = $this->installDatabaseInsertFailureInjector('notifications', 'forced notification failure');
            $response = $this->actingAs($user)->post(route('transactions.store'), [
                'account_id' => $account->id,
                'category_id' => $category->id,
                'transaction_type' => 'expense',
                'amount' => '80.00',
                'transaction_date' => '2026-11-15',
            ]);
            $response->assertServerError();
            $this->assertSame(0, $user->transactions()->count());
            $this->assertDatabaseCount('budget_notification_states', 0);
            $this->assertDatabaseCount('notifications', 0);
        } finally {
            if ($cleanupFailureInjector !== null) {
                $cleanupFailureInjector();
            }
        }
    }

    public function test_recurring_notification_failure_rolls_back_generated_rows_and_rule_cursor(): void
    {
        $this->travelTo('2026-11-03 12:00:00 UTC');
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $rule = RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'start_date' => '2026-11-01',
            'next_execution_date' => '2026-11-01',
        ]);
        $cleanupFailureInjector = null;

        try {
            $cleanupFailureInjector = $this->installDatabaseInsertFailureInjector('notifications', 'forced notification failure');
            try {
                app(RecurringTransactionGenerator::class)->generateForUser($user->id);
                $this->fail('The notification insert should abort the generator transaction.');
            } catch (QueryException) {
                $this->assertSame(0, $rule->transactions()->count());
                $this->assertSame('2026-11-01', $rule->fresh()->next_execution_date->toDateString());
                $this->assertDatabaseCount('notifications', 0);
            }
        } finally {
            if ($cleanupFailureInjector !== null) {
                $cleanupFailureInjector();
            }
        }
    }

    public function test_disabling_recurring_notifications_does_not_disable_generation(): void
    {
        $this->travelTo('2026-11-01 12:00:00 UTC');
        $user = User::factory()->create(['notifications_recurring_enabled' => false]);
        $account = Account::factory()->for($user)->create();
        $rule = RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'start_date' => '2026-11-01',
            'next_execution_date' => '2026-11-01',
        ]);

        $this->assertSame(1, app(RecurringTransactionGenerator::class)->generateForUser($user->id));
        $this->assertSame(1, $rule->transactions()->count());
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_user_deletion_removes_notifications_and_budget_state_after_financial_dependents(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $budget = Budget::factory()->for($user)->create(['category_id' => $category->id]);
        $budget->notificationStates()->create([
            'user_id' => $user->id,
            'alert_type' => 'threshold_80',
            'is_active' => true,
            'crossed_at' => now(),
        ]);
        $user->notify(new BudgetThresholdReached($budget->id, $budget->currency));

        app(UserDeletionService::class)->delete($user);

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $user->id]);
        $this->assertDatabaseMissing('budget_notification_states', ['budget_id' => $budget->id]);
        $this->assertDatabaseMissing('budgets', ['id' => $budget->id]);
    }

    public function test_successful_user_deletion_removes_morph_notifications(): void
    {
        $user = User::factory()->create();
        $user->notify(new BudgetThresholdReached(10, 'RON'));
        $notificationId = $user->notifications()->value('id');
        Category::query()->where('user_id', $user->id)->orderByDesc('id')->get()->each->delete();

        app(UserDeletionService::class)->delete($user);
        $this->assertDatabaseMissing('notifications', ['id' => $notificationId]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_recurring_generation_sends_one_summary_only_for_new_occurrences(): void
    {
        $this->travelTo('2026-11-03 12:00:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $account = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $rule = RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $category->id,
            'frequency' => RecurrenceFrequency::Daily,
            'start_date' => '2026-11-01',
            'next_execution_date' => '2026-11-01',
        ]);
        $generator = app(RecurringTransactionGenerator::class);

        $this->assertSame(3, $generator->generateForUser($user->id));
        $this->assertSame(0, $generator->generateForUser($user->id));
        $this->assertSame(1, $user->notifications()->where('type', RecurringTransactionsGenerated::class)->count());
        $notification = $user->notifications()->where('type', RecurringTransactionsGenerated::class)->firstOrFail();
        $this->assertSame([
            'event' => 'recurring_transactions_generated',
            'count' => 3,
            'from_date' => '2026-11-01',
            'through_date' => '2026-11-03',
        ], $notification->data);
        $this->assertSame(3, $rule->transactions()->count());
    }

    public function test_notifications_are_owner_scoped_and_can_be_marked_read(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $owner->notify(new BudgetThresholdReached(1, 'RON'));
        $owner->notify(new BudgetExceeded(1, 'RON'));
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($otherUser)->get(route('notifications.index'))->assertOk()->assertDontSee('RON');
        $this->patch(route('notifications.read', $notification->id))->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($owner)->get(route('notifications.index', ['filter' => 'unread']))->assertOk()->assertSee('RON');
        $this->patch(route('notifications.read', $notification->id))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertDatabaseHas('notifications', ['id' => $notification->id, 'notifiable_id' => $owner->id]);
        $this->patch(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    /** @return array{User, Account, Category, Budget} */
    private function makeBudgetSetup(array $userAttributes = []): array
    {
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest', ...$userAttributes]);
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $budget = Budget::factory()->for($user)->create([
            'category_id' => $category->id,
            'currency' => 'RON',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'amount_limit' => '100.0000',
        ]);

        return [$user, $account, $category, $budget];
    }

    private function createExpense(User $user, Account $account, Category $category, string $amount): Transaction
    {
        $this->actingAs($user)->post(route('transactions.store'), [
            'account_id' => $account->id,
            'category_id' => $category->id,
            'transaction_type' => 'expense',
            'amount' => $amount,
            'transaction_date' => '2026-11-15',
            'description' => 'Test expense',
        ])->assertRedirect();

        return $user->transactions()->latest('id')->firstOrFail();
    }

    private function updateExpense(User $user, Transaction $transaction, Account $account, Category $category, string $amount): void
    {
        $this->actingAs($user)->put(route('transactions.update', $transaction), [
            'account_id' => $account->id,
            'category_id' => $category->id,
            'transaction_type' => 'expense',
            'amount' => $amount,
            'transaction_date' => '2026-11-15',
            'description' => 'Test expense',
        ])->assertRedirect();
    }
}
