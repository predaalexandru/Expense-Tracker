<?php

namespace Tests\Feature;

use App\Actions\Fortify\ResetUserPassword;
use App\Enums\CategoryType;
use App\Enums\RecurrenceFrequency;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Notifications\BudgetThresholdReached;
use App\Support\UserDeletionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class UserDeletionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_account_deletion_removes_owned_financial_and_authentication_data_and_logs_out(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Current-Password-123!')]);
        $otherUser = User::factory()->create();
        $data = $this->createOwnedData($user);
        $otherData = $this->createOwnedData($otherUser);
        $this->createDatabaseSession($user);
        $this->createPasswordResetToken($user);
        $this->createPasswordResetToken($otherUser);
        $user->notify(new BudgetThresholdReached($data['budget']->id, 'RON'));
        $notificationId = $user->notifications()->value('id');

        $response = $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->delete(route('profile.destroy'), [
                'current_password' => 'Current-Password-123!',
                'confirm_deletion' => '1',
                'user_id' => $otherUser->id,
            ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('accounts', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('categories', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('recurring_transactions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('transactions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('transfers', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('budgets', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('budget_notification_states', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('notifications', ['id' => $notificationId]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->assertModelExists($otherUser);
        $this->assertDatabaseHas('accounts', ['id' => $otherData['account']->id, 'user_id' => $otherUser->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $otherUser->email]);

        User::factory()->create(['email' => $user->email]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_only_the_deletion_service_can_remove_users_and_polymorphic_notifications(): void
    {
        $user = User::factory()->create();
        $user->notify(new BudgetThresholdReached(1, 'RON'));
        $notificationId = $user->notifications()->value('id');

        try {
            $user->delete();
            $this->fail('Deleting a User model directly must be blocked.');
        } catch (LogicException $exception) {
            $this->assertSame('Users must be deleted through UserDeletionService.', $exception->getMessage());
        }

        try {
            User::query()->whereKey($user->getKey())->delete();
            $this->fail('Mass deleting User models through Eloquent must be blocked.');
        } catch (LogicException $exception) {
            $this->assertSame('Users must be deleted through UserDeletionService.', $exception->getMessage());
        }

        try {
            User::query()->truncate();
            $this->fail('Truncating User models through Eloquent must be blocked.');
        } catch (LogicException $exception) {
            $this->assertSame('Users must be deleted through UserDeletionService.', $exception->getMessage());
        }

        $this->assertModelExists($user);
        $this->assertDatabaseHas('notifications', ['id' => $notificationId]);

        app(UserDeletionService::class)->delete($user);

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('notifications', ['id' => $notificationId]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->getKey(),
        ]);
    }

    public function test_password_reset_action_refuses_a_stale_user_deleted_after_the_broker_lookup(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/range/*' => Http::response('', 200),
        ]);

        $user = User::factory()->create();
        $staleUser = User::query()->findOrFail($user->getKey());

        app(UserDeletionService::class)->delete($user);

        $this->expectException(ValidationException::class);

        app(ResetUserPassword::class)->reset($staleUser, [
            'password' => 'New-Secure-Password-123!',
            'password_confirmation' => 'New-Secure-Password-123!',
        ]);
    }

    public function test_account_deletion_requires_authentication_recent_password_confirmation_and_explicit_confirmation(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Current-Password-123!')]);

        $this->delete(route('profile.destroy'), [
            'current_password' => 'Current-Password-123!',
            'confirm_deletion' => '1',
        ])->assertRedirect(route('login'));

        $this->actingAs($user)->get(route('password.confirm'))
            ->assertOk()
            ->assertSee('Confirmă parola');

        $this->delete(route('profile.destroy'), [
            'current_password' => 'Current-Password-123!',
            'confirm_deletion' => '1',
        ])->assertRedirect(route('password.confirm'));

        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->delete(route('profile.destroy'), [
                'current_password' => 'incorrect-password',
                'confirm_deletion' => '1',
            ])
            ->assertSessionHasErrors('current_password');

        $this->delete(route('profile.destroy'), [
            'current_password' => 'Current-Password-123!',
        ])->assertSessionHasErrors('confirm_deletion');

        $this->assertModelExists($user);
    }

    public function test_failed_account_deletion_rolls_back_all_prior_cleanup(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('The forced rollback trigger in this test uses SQLite syntax; InnoDB rollback requires a separate integration test.');
        }

        $user = User::factory()->create(['password' => Hash::make('Current-Password-123!')]);
        $data = $this->createOwnedData($user);
        $this->createDatabaseSession($user);
        $this->createPasswordResetToken($user);
        $user->notify(new BudgetThresholdReached($data['budget']->id, 'RON'));
        DB::unprepared("CREATE TRIGGER fail_transfer_delete BEFORE DELETE ON transfers BEGIN SELECT RAISE(ABORT, 'forced transfer delete failure'); END");

        try {
            $this->actingAs($user)
                ->withSession(['auth.password_confirmed_at' => now()->timestamp])
                ->delete(route('profile.destroy'), [
                    'current_password' => 'Current-Password-123!',
                    'confirm_deletion' => '1',
                ])
                ->assertServerError();

            $this->assertAuthenticatedAs($user);
            $this->assertModelExists($user);
            $this->assertModelExists($data['transaction']);
            $this->assertModelExists($data['transfer']);
            $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id]);
            $this->assertDatabaseHas('budget_notification_states', ['budget_id' => $data['budget']->id]);
            $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS fail_transfer_delete');
        }
    }

    public function test_service_refuses_database_sessions_on_a_different_connection(): void
    {
        $user = User::factory()->create();
        config(['session.driver' => 'database', 'session.connection' => 'separate']);

        $this->expectException(LogicException::class);

        app(UserDeletionService::class)->delete($user);
    }

    public function test_service_refuses_password_reset_tokens_on_a_different_connection(): void
    {
        $user = User::factory()->create();
        config(['auth.passwords.users.connection' => 'separate']);

        $this->expectException(LogicException::class);

        app(UserDeletionService::class)->delete($user);
    }

    public function test_database_sessions_reject_a_deleted_or_unknown_user_id(): void
    {
        $this->expectException(QueryException::class);

        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => 999999,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    public function test_password_reset_tokens_reject_an_email_without_a_user(): void
    {
        $this->expectException(QueryException::class);

        DB::table('password_reset_tokens')->insert([
            'email' => 'deleted-user@example.test',
            'token' => hash('sha256', 'stale-reset-token'),
            'created_at' => now(),
        ]);
    }

    private function createOwnedData(User $user): array
    {
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $destinationAccount = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $parentCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $childCategory = Category::factory()->for($user)->create([
            'category_type' => CategoryType::Expense,
            'parent_id' => $parentCategory->id,
        ]);
        $budget = Budget::factory()->for($user)->create([
            'category_id' => $parentCategory->id,
            'currency' => 'RON',
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
        ]);
        $budget->notificationStates()->create([
            'user_id' => $user->id,
            'alert_type' => 'threshold_80',
            'is_active' => true,
        ]);
        $rule = RecurringTransaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $childCategory->id,
            'frequency' => RecurrenceFrequency::Monthly,
        ]);
        $transaction = Transaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $childCategory->id,
            'recurring_transaction_id' => $rule->id,
            'scheduled_for' => '2026-01-01',
            'transaction_date' => '2026-01-01',
        ]);
        $transfer = Transfer::factory()->for($user)->create([
            'source_account_id' => $account->id,
            'destination_account_id' => $destinationAccount->id,
        ]);

        return compact('account', 'budget', 'childCategory', 'parentCategory', 'rule', 'transaction', 'transfer');
    }

    private function createDatabaseSession(User $user): void
    {
        config(['session.driver' => 'database']);

        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test-agent',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    private function createPasswordResetToken(User $user): void
    {
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => hash('sha256', Str::random(64)),
            'created_at' => now(),
        ]);
    }
}
