<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class BudgetThresholdReached extends Notification
{
    public function __construct(public readonly int $budgetId, public readonly string $currency) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string> */
    public function toDatabase(object $notifiable): array
    {
        return ['event' => 'budget_threshold_80', 'budget_id' => $this->budgetId, 'currency' => $this->currency];
    }
}
