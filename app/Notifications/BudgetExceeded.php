<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class BudgetExceeded extends Notification
{
    public function __construct(public readonly int $budgetId, public readonly string $currency) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string> */
    public function toDatabase(object $notifiable): array
    {
        return ['event' => 'budget_exceeded_100', 'budget_id' => $this->budgetId, 'currency' => $this->currency];
    }
}
