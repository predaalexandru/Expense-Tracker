<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class NotificationPreferenceController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notifications_budget_enabled' => ['sometimes', 'boolean'],
            'notifications_recurring_enabled' => ['sometimes', 'boolean'],
        ]);

        if ($validated === []) {
            throw ValidationException::withMessages(['notifications' => 'Selectați cel puțin o preferință pentru actualizare.']);
        }

        foreach (['notifications_budget_enabled', 'notifications_recurring_enabled'] as $preference) {
            if (array_key_exists($preference, $validated)) {
                $request->user()->setAttribute($preference, $request->boolean($preference));
            }
        }

        $request->user()->save();

        return back()->with('status', 'notification-preferences-updated');
    }
}
