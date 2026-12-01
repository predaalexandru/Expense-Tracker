<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class RecurringTransactionsGenerated extends Notification
{
    public function __construct(public readonly int $count, public readonly string $fromDate, public readonly string $throughDate) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string> */
    public function toDatabase(object $notifiable): array
    {
        return ['event' => 'recurring_transactions_generated', 'count' => $this->count, 'from_date' => $this->fromDate, 'through_date' => $this->throughDate];
    }
}
