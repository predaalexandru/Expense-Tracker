<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_report_shows_currency_separated_totals_categories_months_and_transfer_details(): void
    {
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $ron = Account::factory()->for($user)->create(['name' => 'Cont RON', 'currency' => 'RON']);
        $eur = Account::factory()->for($user)->create(['name' => 'Cont EUR', 'currency' => 'EUR']);
        $expense = Category::factory()->for($user)->create(['name' => 'Locuință', 'category_type' => CategoryType::Expense]);
        $child = Category::factory()->for($user)->create([
            'name' => 'Utilități',
            'category_type' => CategoryType::Expense,
            'parent_id' => $expense->id,
        ]);
        $income = Category::factory()->for($user)->create(['name' => 'Salariu', 'category_type' => CategoryType::Income]);
        $this->createTransaction($user, $ron, $expense, TransactionType::Expense, '60.00', '2026-01-05');
        $this->createTransaction($user, $ron, $child, TransactionType::Expense, '40.00', '2026-01-07');
        $this->createTransaction($user, $ron, $income, TransactionType::Income, '150.00', '2026-01-10');
        $this->createTransaction($user, $eur, $expense, TransactionType::Expense, '20.00', '2026-01-12');
        $this->createTransaction($user, $ron, $expense, TransactionType::Expense, '50.00', '2025-12-05');
        $this->createTransaction($user, $ron, $income, TransactionType::Income, '100.00', '2025-12-10');
        $transfer = Transfer::factory()->for($user)->create([
            'source_account_id' => $ron->id,
            'destination_account_id' => $eur->id,
            'source_amount' => '50.00',
            'destination_amount' => '10.00',
            'exchange_rate' => '0.2000000000',
            'transfer_date' => '2026-01-14',
            'description' => 'Schimb pentru economii',
        ]);

        $response = $this->actingAs($user)->get(route('reports.index', [
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
        ]));

        $response->assertOk();
        $response->assertSee('150.00 RON');
        $response->assertSee('100.00 RON');
        $response->assertSee('10.00 EUR');
        $response->assertSee('Locuință');
        $response->assertSee('Utilități');
        $response->assertSee('Curs istoric: 0.2');
        $response->assertSee('role="img" aria-label="2026-01 RON: venituri 150.00, cheltuieli 100.00"', false);
        $response->assertViewHas('presentation', function (array $presentation) use ($expense, $child, $transfer): bool {
            $categories = $presentation['currencies']['RON']['categories']['expense'];
            $parentCategory = collect($categories)->firstWhere('category_id', $expense->id);
            $childCategory = collect($categories)->firstWhere('category_id', $child->id);

            $this->assertSame('150.00', $presentation['currencies']['RON']['totals']['income']);
            $this->assertSame('100.00', $presentation['currencies']['RON']['totals']['expense']);
            $this->assertSame('50.00', $presentation['currencies']['RON']['totals']['net']);
            $this->assertSame('50.00', $presentation['currencies']['RON']['comparison']['income']['difference']);
            $this->assertSame('50.0', $presentation['currencies']['RON']['comparison']['income']['percentage_change']);
            $this->assertSame('60.00', $parentCategory['amount']);
            $this->assertSame('60.0', $parentCategory['share_percentage']);
            $this->assertSame('40.00', $childCategory['amount']);
            $this->assertSame('40.0', $childCategory['share_percentage']);
            $this->assertSame('2026-01', $presentation['evolution']['RON'][0]['month']);
            $this->assertSame('50.00', $presentation['transfer_totals']['RON']['outgoing']);
            $this->assertSame('10.00', $presentation['transfer_totals']['EUR']['incoming']);

            return $transfer->id > 0;
        });
        $response->assertViewHas('transferDetails', fn ($transfers): bool => $transfers->total() === 1
            && $transfers->first()->id === $transfer->id
            && $transfers->first()->source_currency === 'RON'
            && $transfers->first()->destination_currency === 'EUR');
    }

    public function test_report_filters_compose_and_exclude_other_users_data(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ron = Account::factory()->for($user)->create(['currency' => 'RON']);
        $eur = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $otherAccount = Account::factory()->for($otherUser)->create(['currency' => 'RON']);
        $expense = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $otherCategory = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $income = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $this->createTransaction($user, $ron, $expense, TransactionType::Expense, '12.34', '2026-02-10');
        $this->createTransaction($user, $ron, $otherCategory, TransactionType::Expense, '50.00', '2026-02-10');
        $this->createTransaction($user, $eur, $expense, TransactionType::Expense, '99.00', '2026-02-10');
        $this->createTransaction($user, $ron, $income, TransactionType::Income, '75.00', '2026-02-10');
        $this->createTransaction($otherUser, $otherAccount, Category::factory()->for($otherUser)->create(), TransactionType::Expense, '999.99', '2026-02-10');

        $response = $this->actingAs($user)->get(route('reports.index', [
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'account_id' => $ron->id,
            'category_id' => $expense->id,
            'transaction_type' => 'expense',
            'currency' => 'RON',
        ]));

        $response->assertOk();
        $response->assertSee('12.34 RON');
        $response->assertDontSee('999.99');
        $response->assertViewHas('presentation', function (array $presentation): bool {
            $this->assertSame(['RON'], array_keys($presentation['currencies']));
            $this->assertSame('12.34', $presentation['currencies']['RON']['totals']['expense']);
            $this->assertSame('0.00', $presentation['currencies']['RON']['totals']['income']);

            return true;
        });
    }

    public function test_default_report_period_uses_the_users_local_calendar_date(): void
    {
        $this->travelTo('2026-10-31 22:30:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertViewHas('period', fn ($period): bool => $period->startDate === '2026-11-01'
            && $period->endDate === '2026-11-01'
            && $period->timezone === 'Europe/Bucharest');
    }

    public function test_report_and_export_routes_require_verified_authentication(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.export'))->assertRedirect(route('login'));

        $unverifiedUser = User::factory()->unverified()->create();
        $this->actingAs($unverifiedUser)->get(route('reports.index'))->assertRedirect(route('verification.notice'));
        $this->get(route('reports.export'))->assertRedirect(route('verification.notice'));
    }

    public function test_report_rejects_invalid_period_and_incompatible_filter_combinations(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $otherAccount = Account::factory()->for($otherUser)->create(['currency' => 'EUR']);
        $expense = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $income = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);

        $this->from(route('reports.index'))->actingAs($user)->get(route('reports.index', [
            'start_date' => '2026-02-30',
            'end_date' => '2026-03-01',
        ]))->assertRedirect(route('reports.index'))->assertSessionHasErrors('start_date');

        $this->from(route('reports.index'))->followingRedirects()->get(route('reports.index', [
            'start_date' => '2026-02-30',
            'end_date' => '2026-03-01',
        ]))->assertOk()->assertSee('aria-invalid="true"', false)->assertSee('role="alert"', false);

        $this->from(route('reports.index'))->get(route('reports.index', [
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-01',
        ]))->assertRedirect(route('reports.index'))->assertSessionHasErrors('end_date');

        $this->from(route('reports.index'))->get(route('reports.index', ['account_id' => $otherAccount->id]))
            ->assertRedirect(route('reports.index'))->assertSessionHasErrors('account_id');

        $this->from(route('reports.index'))->get(route('reports.index', ['category_id' => $expense->id, 'transaction_type' => 'income']))
            ->assertRedirect(route('reports.index'))->assertSessionHasErrors('category_id');

        $this->from(route('reports.index'))->get(route('reports.index', ['account_id' => $account->id, 'currency' => 'EUR']))
            ->assertRedirect(route('reports.index'))->assertSessionHasErrors('currency');

        $this->from(route('reports.index'))->get(route('reports.index', ['category_id' => Category::factory()->for($otherUser)->create()->id]))
            ->assertRedirect(route('reports.index'))->assertSessionHasErrors('category_id');
    }

    public function test_report_reflects_transaction_edits_and_deletions_without_cached_totals(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create(['currency' => 'RON']);
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $transaction = $this->createTransaction($user, $account, $category, TransactionType::Expense, '15.00', '2026-04-10');
        $period = ['start_date' => '2026-04-01', 'end_date' => '2026-04-30'];

        $this->actingAs($user)->get(route('reports.index', $period))->assertOk()->assertSee('15.00 RON');

        $transaction->update(['amount' => '25.00']);
        $this->get(route('reports.index', $period))->assertOk()->assertSee('25.00 RON')->assertDontSee('15.00 RON');

        $transaction->delete();
        $this->get(route('reports.index', $period))->assertOk()->assertSee('Nu există venituri sau cheltuieli');
    }

    public function test_csv_export_applies_filters_and_neutralizes_formula_injection(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = Account::factory()->for($user)->create(['name' => '=SUM(1,1)', 'currency' => 'RON']);
        $destination = Account::factory()->for($user)->create(['currency' => 'EUR']);
        $otherAccount = Account::factory()->for($otherUser)->create(['currency' => 'RON']);
        $expense = Category::factory()->for($user)->create(['name' => 'Cheltuieli', 'category_type' => CategoryType::Expense]);
        $income = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);
        $transaction = $this->createTransaction($user, $account, $expense, TransactionType::Expense, '12.3400', '2026-05-10', '=HYPERLINK("https://example.test")');
        $this->createTransaction($user, $account, $income, TransactionType::Income, '99.00', '2026-05-10');
        $this->createTransaction($otherUser, $otherAccount, Category::factory()->for($otherUser)->create(), TransactionType::Expense, '999.99', '2026-05-10');
        Transfer::factory()->for($user)->create([
            'source_account_id' => $account->id,
            'destination_account_id' => $destination->id,
            'source_amount' => '5.00',
            'destination_amount' => '1.00',
            'exchange_rate' => '0.2000000000',
            'transfer_date' => '2026-05-11',
        ]);

        $response = $this->actingAs($user)->get(route('reports.export', [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
            'account_id' => $account->id,
            'category_id' => $expense->id,
            'transaction_type' => 'expense',
            'currency' => 'RON',
        ]));

        $response->assertOk()->assertDownload('financial-report-2026-05-01-to-2026-05-31.csv')->assertStreamed();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("transaction,{$transaction->id},2026-05-10,expense,12.34,RON", $csv);
        $this->assertStringContainsString("'=SUM(1,1)", $csv);
        $this->assertStringContainsString("'=HYPERLINK(", $csv);
        $this->assertStringContainsString('transfer,', $csv);
        $transferRow = collect(explode("\r\n", trim($csv)))
            ->map(fn (string $row): array => str_getcsv($row))
            ->first(fn (array $row): bool => ($row[0] ?? null) === 'transfer');
        $this->assertCount(17, $transferRow);
        $this->assertSame("'=SUM(1,1)", $transferRow[8]);
        $this->assertSame('5', $transferRow[10]);
        $this->assertStringNotContainsString('99.00', $csv);
        $this->assertStringNotContainsString('999.99', $csv);
    }

    public function test_csv_escapes_formula_prefixes_and_preserves_text_and_decimal_cells(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create([
            'name' => " =SUM(1,1), \"cont\"\nlinia",
            'currency' => 'KWD',
        ]);
        $destination = Account::factory()->for($user)->create(['currency' => 'RON']);
        $category = Category::factory()->for($user)->create([
            'name' => "\t@Categorie",
            'category_type' => CategoryType::Expense,
        ]);
        $formulaPrefixes = ['=1+1', '+1+1', '-1+1', '@SUM(A1)', ' =1+1', "\x1B+1+1"];

        foreach ($formulaPrefixes as $index => $description) {
            Transaction::factory()->for($user)->create([
                'account_id' => $source->id,
                'category_id' => $category->id,
                'transaction_type' => TransactionType::Expense,
                'amount' => '1234567.8910',
                'transaction_date' => '2026-07-15',
                'description' => $description,
                'notes' => $index === 5 ? "\t-1+1, \"notÄƒ\"\r\nlinie nouÄƒ" : "NotÄƒ, \"citat\"\r\ncontinuare",
            ]);
        }

        Transfer::factory()->for($user)->create([
            'source_account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'source_amount' => '1234567.8910',
            'destination_amount' => '45678.91',
            'exchange_rate' => '0.0370000000',
            'transfer_date' => '2026-07-15',
            'description' => "-1+1, \"transfer\"\r\nlinie nouÄƒ",
            'notes' => "\t@SUM(A1)",
        ]);

        $response = $this->actingAs($user)->get(route('reports.export', [
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-31',
        ]));

        $response->assertOk()->assertStreamed();
        $rows = $this->parseCsv($response->streamedContent());

        $this->assertCount(8, $rows);
        $this->assertSame("' =SUM(1,1), \"cont\"\nlinia", $rows[1][6]);
        $this->assertSame("'\t@Categorie", $rows[1][7]);

        foreach ($formulaPrefixes as $index => $formulaPrefix) {
            $this->assertSame("'".$formulaPrefix, $rows[$index + 1][15]);
            $this->assertSame('1234567.891', $rows[$index + 1][4]);
            $this->assertSame('KWD', $rows[$index + 1][5]);
        }

        $this->assertSame("'\t-1+1, \"notÄƒ\"\r\nlinie nouÄƒ", $rows[6][16]);
        $this->assertSame('transfer', $rows[7][0]);
        $this->assertSame('1234567.891', $rows[7][10]);
        $this->assertSame('KWD', $rows[7][11]);
        $this->assertSame('45678.91', $rows[7][12]);
        $this->assertSame("'-1+1, \"transfer\"\r\nlinie nouÄƒ", $rows[7][15]);
        $this->assertSame("'\t@SUM(A1)", $rows[7][16]);
    }

    public function test_report_paginates_transfer_details_and_preserves_query_filters(): void
    {
        $user = User::factory()->create();
        $source = Account::factory()->for($user)->create(['currency' => 'RON']);
        $destination = Account::factory()->for($user)->create(['currency' => 'RON']);

        foreach (range(1, 21) as $index) {
            Transfer::factory()->for($user)->create([
                'source_account_id' => $source->id,
                'destination_account_id' => $destination->id,
                'transfer_date' => '2026-08-15',
                'description' => 'Transfer '.$index,
            ]);
        }

        $filters = [
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-31',
            'account_id' => $source->id,
        ];
        $response = $this->actingAs($user)->get(route('reports.index', $filters));

        $response->assertOk();
        $response->assertViewHas('transferDetails', function ($transfers): bool {
            $this->assertSame(21, $transfers->total());
            $this->assertSame(20, $transfers->perPage());
            $this->assertTrue($transfers->hasPages());

            return true;
        });

        $secondPage = $this->get(route('reports.index', [...$filters, 'page' => 2]));
        $secondPage->assertOk()->assertViewHas('transferDetails', fn ($transfers): bool => $transfers->currentPage() === 2
            && $transfers->count() === 1
            && $transfers->first()->description === 'Transfer 1');
    }

    public function test_report_query_count_does_not_grow_per_transaction(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->for($user)->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $this->createTransaction($user, $account, $category, TransactionType::Expense, '1.00', '2026-06-10');

        $singleRecordQueryCount = $this->countReportQueries($user);

        foreach (range(1, 500) as $index) {
            $this->createTransaction($user, $account, $category, TransactionType::Expense, '1.00', '2026-06-10');
        }

        $manyRecordsQueryCount = $this->countReportQueries($user);

        $this->assertSame(8, $singleRecordQueryCount);
        $this->assertSame(9, $manyRecordsQueryCount);
        $this->assertSame($singleRecordQueryCount + 1, $manyRecordsQueryCount);
    }

    private function createTransaction(
        User $user,
        Account $account,
        Category $category,
        TransactionType $type,
        string $amount,
        string $date,
        ?string $description = null,
    ): Transaction {
        return Transaction::factory()->for($user)->create([
            'account_id' => $account->id,
            'category_id' => $category->id,
            'transaction_type' => $type,
            'amount' => $amount,
            'transaction_date' => $date,
            'description' => $description ?? 'Test transaction',
        ]);
    }

    private function countReportQueries(User $user): int
    {
        $count = 0;
        $shouldCount = false;
        DB::listen(function (QueryExecuted $query) use (&$count, &$shouldCount): void {
            if ($shouldCount && str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $count++;
            }
        });

        $shouldCount = true;
        $this->actingAs($user)->get(route('reports.index', [
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
        ]))->assertOk();
        $shouldCount = false;

        return $count;
    }

    /** @return array<int, array<int, string|null>> */
    private function parseCsv(string $csv): array
    {
        $stream = fopen('php://temp', 'w+b');
        $this->assertNotFalse($stream);
        fwrite($stream, $csv);
        rewind($stream);

        $rows = [];

        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }
}
