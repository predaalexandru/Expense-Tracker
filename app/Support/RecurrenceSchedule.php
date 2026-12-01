<?php

namespace App\Support;

use App\Enums\RecurrenceFrequency;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeZone;
use InvalidArgumentException;

class RecurrenceSchedule
{
    public function todayFor(User $user): string
    {
        return CarbonImmutable::now($user->timezone)->toDateString();
    }

    public function nextAfter(
        string $currentOccurrence,
        string $startDate,
        RecurrenceFrequency $frequency,
        int $interval,
        ?string $endDate = null,
    ): ?string {
        if ($interval < 1) {
            throw new InvalidArgumentException('The recurrence interval must be positive.');
        }

        $start = $this->date($startDate);
        $current = $this->date($currentOccurrence);
        $end = $endDate === null ? null : $this->date($endDate);

        if ($end !== null && $end < $start) {
            throw new InvalidArgumentException('The recurrence end date cannot precede its start date.');
        }

        if ($current < $start) {
            $candidate = $start;
        } else {
            $candidate = match ($frequency) {
                RecurrenceFrequency::Daily => $current->addDays($interval),
                RecurrenceFrequency::Weekly => $current->addWeeks($interval),
                RecurrenceFrequency::Monthly => $this->nextAnchoredMonth($current, $start, $interval),
                RecurrenceFrequency::Yearly => $this->nextAnchoredYear($current, $start, $interval),
            };
        }

        return $end !== null && $candidate > $end ? null : $candidate->toDateString();
    }

    private function nextAnchoredMonth(CarbonImmutable $current, CarbonImmutable $start, int $interval): CarbonImmutable
    {
        $monthDifference = (($current->year - $start->year) * 12) + $current->month - $start->month;
        $step = max(0, intdiv($monthDifference, $interval));

        do {
            $step++;
            $month = $start->startOfMonth()->addMonths(($step - 1) * $interval);
            $day = min($start->day, $month->daysInMonth);
            $candidate = $month->setDate($month->year, $month->month, $day);
        } while ($candidate <= $current);

        return $candidate;
    }

    private function nextAnchoredYear(CarbonImmutable $current, CarbonImmutable $start, int $interval): CarbonImmutable
    {
        $yearDifference = $current->year - $start->year;
        $step = max(0, intdiv($yearDifference, $interval));

        do {
            $step++;
            $year = $start->year + (($step - 1) * $interval);
            $targetMonth = CarbonImmutable::create($year, $start->month, 1, 0, 0, 0, 'UTC');
            $day = min($start->day, $targetMonth->daysInMonth);
            $candidate = $targetMonth->setDate($year, $start->month, $day);
        } while ($candidate <= $current);

        return $candidate;
    }

    private function date(string $date): CarbonImmutable
    {
        $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));

        if ($parsedDate === false) {
            throw new InvalidArgumentException('Recurrence dates must use the Y-m-d format.');
        }

        return $parsedDate;
    }
}
