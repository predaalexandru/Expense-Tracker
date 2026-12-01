<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\FinancialPeriod;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class FinancialPeriodTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_rejects_invalid_calendar_dates(): void
    {
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);

        $this->expectException(InvalidArgumentException::class);
        FinancialPeriod::fromDates($user, '2026-02-30', '2026-03-01');
    }

    public function test_rejects_a_start_date_after_the_end_date(): void
    {
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);

        $this->expectException(InvalidArgumentException::class);
        FinancialPeriod::fromDates($user, '2026-03-02', '2026-03-01');
    }

    public function test_current_month_uses_the_users_local_calendar_date_without_utc_date_shifts(): void
    {
        $this->travelTo('2026-10-31 22:30:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);

        $period = FinancialPeriod::currentMonthToDate($user);

        $this->assertSame('2026-11-01', $period->startDate);
        $this->assertSame('2026-11-01', $period->endDate);
        $this->assertSame('Europe/Bucharest', $period->timezone);
    }

    public function test_current_month_comparison_uses_the_same_day_of_the_previous_month_and_clamps_month_end(): void
    {
        $this->travelTo('2026-03-31 20:30:00 UTC');
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);

        $comparison = FinancialPeriod::currentMonthToDate($user)->previousComparable();

        $this->assertSame('2026-02-01', $comparison->startDate);
        $this->assertSame('2026-02-28', $comparison->endDate);
    }

    public function test_custom_period_comparison_has_the_same_inclusive_duration(): void
    {
        $user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
        $period = FinancialPeriod::fromDates($user, '2026-03-10', '2026-03-19');

        $comparison = $period->previousComparable();

        $this->assertSame('2026-02-28', $comparison->startDate);
        $this->assertSame('2026-03-09', $comparison->endDate);
    }
}
