<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class FinancialPeriod
{
    private function __construct(
        public string $startDate,
        public string $endDate,
        public string $timezone,
        public bool $isCurrentMonthToDate,
    ) {}

    public static function fromDates(User $user, string $startDate, string $endDate): self
    {
        self::assertDate($startDate);
        self::assertDate($endDate);

        if ($startDate > $endDate) {
            throw new InvalidArgumentException('The financial period start date cannot follow its end date.');
        }

        $timezone = new DateTimeZone($user->timezone);
        $today = CarbonImmutable::now($timezone)->toDateString();
        $start = self::date($startDate);
        $isCurrentMonthToDate = $start->day === 1
            && $start->format('Y-m') === substr($today, 0, 7)
            && $endDate === $today;

        return new self($startDate, $endDate, $user->timezone, $isCurrentMonthToDate);
    }

    public static function currentMonthToDate(User $user): self
    {
        $today = CarbonImmutable::now(new DateTimeZone($user->timezone));

        return new self($today->startOfMonth()->toDateString(), $today->toDateString(), $user->timezone, true);
    }

    public function previousComparable(): self
    {
        $start = self::date($this->startDate);
        $end = self::date($this->endDate);

        if ($this->isCurrentMonthToDate) {
            $previousMonthStart = $start->subMonth()->startOfMonth();
            $previousMonthEnd = $previousMonthStart->endOfMonth();
            $day = min($end->day, $previousMonthEnd->day);

            return new self(
                $previousMonthStart->toDateString(),
                $previousMonthStart->setDay($day)->toDateString(),
                $this->timezone,
                false,
            );
        }

        $durationInDays = (int) $start->diffInDays($end) + 1;
        $previousEnd = $start->subDay();
        $previousStart = $previousEnd->subDays($durationInDays - 1);

        return new self($previousStart->toDateString(), $previousEnd->toDateString(), $this->timezone, false);
    }

    public function assertTimezone(User $user): void
    {
        if ($this->timezone !== $user->timezone) {
            throw new InvalidArgumentException('The financial period must use the authenticated user timezone.');
        }
    }

    private static function assertDate(string $date): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            throw new InvalidArgumentException('Financial period dates must use the Y-m-d format.');
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        if (! checkdate($month, $day, $year)) {
            throw new InvalidArgumentException('The financial period contains an invalid calendar date.');
        }
    }

    private static function date(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC');
    }
}
