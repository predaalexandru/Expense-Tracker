<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransferManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_same_currency_transfer_keeps_amounts_equal_and_does_not_affect_transactions_or_balances(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'RON', 'opening_balance' => '500.00']);
        $destination = Account::factory()->for($user)->create(['currency' => 'RON', 'opening_balance' => '20.00']);

        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($source, $destination, [
            'source_amount' => '125.50',
            'exchange_rate' => '1',
        ]))->assertRedirect();

        $transfer = $user->transfers()->firstOrFail();
        $this->assertSame('125.5000', $transfer->source_amount);
        $this->assertSame('125.5000', $transfer->destination_amount);
        $this->assertSame('1.0000000000', $transfer->exchange_rate);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('500.0000', $source->fresh()->opening_balance);
        $this->assertSame('20.0000', $destination->fresh()->opening_balance);
    }

    public function test_foreign_currency_transfer_rounds_half_up_and_preserves_historical_values(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $destination = Account::factory()->for($user)->create(['currency' => 'USD']);

        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($source, $destination, [
            'source_amount' => '1.00',
            'exchange_rate' => '1.005',
            'destination_amount' => '999999.99',
        ]))->assertRedirect();

        $transfer = $user->transfers()->firstOrFail();
        $this->assertSame('1.0000', $transfer->source_amount);
        $this->assertSame('1.0100', $transfer->destination_amount);
        $this->assertSame('1.0050000000', $transfer->exchange_rate);

        Config::set('currencies.supported.USD', 3);

        $this->assertSame('1.0100', $transfer->fresh()->destination_amount);
        $this->assertSame('1.0050000000', $transfer->fresh()->exchange_rate);
    }

    public function test_large_decimal_conversion_remains_exact_without_float_arithmetic(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'RON']);
        $destination = Account::factory()->for($user)->create(['currency' => 'USD']);

        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($source, $destination, [
            'source_amount' => '999999999999999.99',
            'exchange_rate' => '0.0000000001',
        ]))->assertRedirect();

        $this->assertSame('100000.0000', $user->transfers()->firstOrFail()->destination_amount);
    }

    public function test_rejects_conversions_that_round_to_zero_or_exceed_destination_storage(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'JPY']);
        $destination = Account::factory()->for($user)->create(['currency' => 'EUR']);

        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($source, $destination, [
            'source_amount' => '1',
            'exchange_rate' => '0.001',
        ]))->assertSessionHasErrors('exchange_rate');

        $source->update(['currency' => 'RON']);
        $this->post(route('transfers.store'), $this->validInput($source, $destination, [
            'source_amount' => '999999999999999.99',
            'exchange_rate' => '9999999999.9999999999',
        ]))->assertSessionHasErrors('exchange_rate');

        $this->assertDatabaseCount('transfers', 0);
    }

    public static function destinationCurrencyPrecisions(): array
    {
        return [
            'zero decimal JPY' => ['JPY', '1.5', '2.0000'],
            'two decimal EUR' => ['EUR', '1.005', '1.0100'],
            'three decimal KWD' => ['KWD', '1.2345', '1.2350'],
        ];
    }

    #[DataProvider('destinationCurrencyPrecisions')]
    public function test_destination_amount_is_rounded_once_to_currency_precision(string $currency, string $rate, string $expectedAmount): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'RON']);
        $destination = Account::factory()->for($user)->create(['currency' => $currency]);

        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($source, $destination, [
            'source_amount' => '1.00',
            'exchange_rate' => $rate,
        ]))->assertRedirect();

        $this->assertSame($expectedAmount, $user->transfers()->firstOrFail()->destination_amount);
    }

    public static function invalidMoneyInputs(): array
    {
        return [
            'zero source amount' => ['source_amount', '0'],
            'negative source amount' => ['source_amount', '-1'],
            'zero exchange rate' => ['exchange_rate', '0'],
            'negative exchange rate' => ['exchange_rate', '-1'],
            'too many rate decimals' => ['exchange_rate', '1.12345678901'],
            'too many rate integer digits' => ['exchange_rate', '12345678901'],
        ];
    }

    #[DataProvider('invalidMoneyInputs')]
    public function test_rejects_non_positive_or_out_of_range_money_inputs(string $field, string $value): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $destination = Account::factory()->for($user)->create(['currency' => 'JPY']);

        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($source, $destination, [$field => $value]))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_source_amount_obeys_zero_two_and_three_decimal_currency_precision(): void
    {
        $user = User::factory()->create();
        $jpySource = Account::factory()->for($user)->create(['currency' => 'JPY']);
        $ronDestination = Account::factory()->for($user)->create(['currency' => 'RON']);
        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($jpySource, $ronDestination, [
            'source_amount' => '1.1',
        ]))->assertSessionHasErrors('source_amount');

        $kwdSource = Account::factory()->for($user)->create(['currency' => 'KWD']);
        $usdDestination = Account::factory()->for($user)->create(['currency' => 'USD']);
        $this->post(route('transfers.store'), $this->validInput($kwdSource, $usdDestination, [
            'source_amount' => '1.2345',
        ]))->assertSessionHasErrors('source_amount');

        $eurSource = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $jpyDestination = Account::factory()->for($user)->create(['currency' => 'JPY']);
        $this->post(route('transfers.store'), $this->validInput($eurSource, $jpyDestination, [
            'source_amount' => '1.00',
            'exchange_rate' => '1.5',
        ]))->assertRedirect();

        $this->assertDatabaseCount('transfers', 1);
    }

    public function test_rejects_same_account_inactive_accounts_and_non_unit_same_currency_rate(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'RON']);
        $destination = Account::factory()->for($user)->create(['currency' => 'RON']);

        $this->actingAs($user)->post(route('transfers.store'), $this->validInput($source, $source))
            ->assertSessionHasErrors('destination_account_id');
        $this->post(route('transfers.store'), $this->validInput($source, $destination, ['exchange_rate' => '1.01']))
            ->assertSessionHasErrors('exchange_rate');
        $destination->update(['is_active' => false]);
        $this->post(route('transfers.store'), $this->validInput($source, $destination))
            ->assertSessionHasErrors('destination_account_id');

        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_rejects_foreign_accounts_and_database_foreign_keys_enforce_account_ownership(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownedAccount = Account::factory()->for($owner)->create();
        $otherAccount = Account::factory()->for($otherUser)->create();

        $this->actingAs($owner)->post(route('transfers.store'), $this->validInput($ownedAccount, $otherAccount))
            ->assertSessionHasErrors('destination_account_id');
        $this->post(route('transfers.store'), $this->validInput($otherAccount, $ownedAccount))
            ->assertSessionHasErrors('source_account_id');

        try {
            DB::table('transfers')->insert($this->databaseRow($owner->id, $otherAccount->id, $ownedAccount->id));
            $this->fail('The destination owner composite foreign key must reject another user account.');
        } catch (QueryException) {
            $this->assertDatabaseCount('transfers', 0);
        }

        try {
            DB::table('transfers')->insert($this->databaseRow($owner->id, $ownedAccount->id, $otherAccount->id));
            $this->fail('The source owner composite foreign key must reject another user account.');
        } catch (QueryException) {
            $this->assertDatabaseCount('transfers', 0);
        }
    }

    public function test_transfer_relationships_and_account_deletion_restrictions_are_enforced(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create();
        $destination = Account::factory()->for($user)->create();
        $transfer = Transfer::factory()->for($user)->create([
            'source_account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'source_amount' => '12.34',
            'destination_amount' => '15.678',
            'exchange_rate' => '1.2700000000',
        ]);

        $this->assertTrue($transfer->user->is($user));
        $this->assertTrue($transfer->sourceAccount->is($source));
        $this->assertTrue($transfer->destinationAccount->is($destination));
        $this->assertTrue($source->outgoingTransfers->contains('id', $transfer->id));
        $this->assertTrue($destination->incomingTransfers->contains('id', $transfer->id));
        $this->assertSame('12.3400', $transfer->source_amount);
        $this->assertSame('15.6780', $transfer->destination_amount);
        $this->assertSame('1.2700000000', $transfer->exchange_rate);

        try {
            $source->delete();
            $this->fail('A source account referenced by a transfer must be restricted from deletion.');
        } catch (QueryException) {
            $this->assertModelExists($transfer->fresh());
        }

        try {
            $destination->delete();
            $this->fail('A destination account referenced by a transfer must be restricted from deletion.');
        } catch (QueryException) {
            $this->assertModelExists($transfer->fresh());
        }
    }

    public function test_transfers_are_isolated_and_owner_can_view_update_and_delete_them(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $source = Account::factory()->for($owner)->create(['currency' => 'RON']);
        $destination = Account::factory()->for($owner)->create(['currency' => 'RON']);
        $otherSource = Account::factory()->for($otherUser)->create();
        $otherDestination = Account::factory()->for($otherUser)->create();
        $ownedTransfer = Transfer::factory()->for($owner)->create([
            'source_account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'description' => 'Transfer privat',
        ]);
        $foreignTransfer = Transfer::factory()->for($otherUser)->create([
            'source_account_id' => $otherSource->id,
            'destination_account_id' => $otherDestination->id,
            'description' => 'Alt transfer privat',
        ]);

        $this->actingAs($owner)->get(route('transfers.index'))->assertOk()->assertSee('Transfer privat')->assertDontSee('Alt transfer privat');
        $this->get(route('transfers.show', $ownedTransfer))->assertOk()->assertSee('RON');
        $this->get(route('transfers.show', $foreignTransfer))->assertNotFound();
        $this->get(route('transfers.edit', $foreignTransfer))->assertNotFound();
        $this->put(route('transfers.update', $foreignTransfer), $this->validInput($source, $destination))->assertNotFound();
        $this->delete(route('transfers.destroy', $foreignTransfer))->assertNotFound();

        $this->put(route('transfers.update', $ownedTransfer), $this->validInput($source, $destination, [
            'source_amount' => '12.50',
            'exchange_rate' => '1',
            'description' => 'Transfer corectat',
        ]))->assertRedirect(route('transfers.show', $ownedTransfer));
        $this->assertDatabaseHas('transfers', ['id' => $ownedTransfer->id, 'source_amount' => '12.5000', 'destination_amount' => '12.5000', 'description' => 'Transfer corectat']);

        $this->delete(route('transfers.destroy', $ownedTransfer))->assertRedirect(route('transfers.index'));
        $this->assertDatabaseMissing('transfers', ['id' => $ownedTransfer->id]);
        $this->assertDatabaseHas('transfers', ['id' => $foreignTransfer->id, 'user_id' => $otherUser->id]);
    }

    public function test_transfer_list_filter_matches_either_account_and_date_range(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create();
        $destination = Account::factory()->for($user)->create();
        $otherAccount = Account::factory()->for($user)->create();
        $matching = Transfer::factory()->for($user)->create([
            'source_account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'transfer_date' => '2026-01-15',
            'description' => 'În filtru',
        ]);
        Transfer::factory()->for($user)->create([
            'source_account_id' => $otherAccount->id,
            'destination_account_id' => $destination->id,
            'transfer_date' => '2025-12-31',
            'description' => 'În afara intervalului',
        ]);

        $this->actingAs($user)->get(route('transfers.index', [
            'account_id' => $destination->id,
            'from_date' => '2026-01-01',
            'to_date' => '2026-01-31',
        ]))->assertOk()->assertSee('În filtru')->assertDontSee('În afara intervalului');

        $this->assertModelExists($matching);
    }

    public function test_transfer_migration_has_the_owner_key_indexes_and_rolls_back(): void
    {
        $indexes = Schema::getIndexes('transfers');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id']));
        $this->assertTrue(Schema::hasIndex('transfers', ['user_id', 'transfer_date']));
        $this->assertTrue(Schema::hasIndex('transfers', ['source_account_id', 'user_id']));
        $this->assertTrue(Schema::hasIndex('transfers', ['destination_account_id', 'user_id']));
        $this->assertTrue(Schema::hasIndex('transfers', ['source_account_id', 'transfer_date']));
        $this->assertTrue(Schema::hasIndex('transfers', ['destination_account_id', 'transfer_date']));
        $this->assertTrue(Schema::hasColumns('transfers', [
            'id', 'user_id', 'source_account_id', 'destination_account_id', 'source_amount', 'destination_amount',
            'exchange_rate', 'transfer_date', 'description', 'notes', 'created_at', 'updated_at',
        ]));

        $migration = require database_path('migrations/2026_11_30_143632_create_transfers_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('transfers'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('transfers'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validInput(Account $source, Account $destination, array $overrides = []): array
    {
        return [
            'source_account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'source_amount' => '10.00',
            'exchange_rate' => '1',
            'transfer_date' => '2026-01-15',
            'description' => 'Transfer de test',
            'notes' => 'Notă de test',
            ...$overrides,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function databaseRow(int $userId, int $sourceAccountId, int $destinationAccountId): array
    {
        return [
            'user_id' => $userId,
            'source_account_id' => $sourceAccountId,
            'destination_account_id' => $destinationAccountId,
            'source_amount' => '1.0000',
            'destination_amount' => '1.0000',
            'exchange_rate' => '1.0000000000',
            'transfer_date' => '2026-01-15',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
