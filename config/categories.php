<?php

return [
    'defaults' => [
        ['key' => 'income_salary', 'name' => 'Salariu', 'type' => 'income', 'color' => '#16A34A', 'icon' => 'briefcase', 'parent' => null],
        ['key' => 'income_other', 'name' => 'Alte venituri', 'type' => 'income', 'color' => '#15803D', 'icon' => 'plus-circle', 'parent' => null],
        ['key' => 'expense_food', 'name' => 'Alimentație', 'type' => 'expense', 'color' => '#EA5808', 'icon' => 'utensils', 'parent' => null],
        ['key' => 'expense_groceries', 'name' => 'Cumpărături alimentare', 'type' => 'expense', 'color' => '#F97316', 'icon' => 'shopping-basket', 'parent' => 'expense_food'],
        ['key' => 'expense_housing', 'name' => 'Locuință', 'type' => 'expense', 'color' => '#2563EB', 'icon' => 'house', 'parent' => null],
        ['key' => 'expense_transport', 'name' => 'Transport', 'type' => 'expense', 'color' => '#7C3AED', 'icon' => 'car', 'parent' => null],
        ['key' => 'expense_public_transport', 'name' => 'Transport public', 'type' => 'expense', 'color' => '#8B5CF6', 'icon' => 'bus', 'parent' => 'expense_transport'],
        ['key' => 'expense_health', 'name' => 'Sănătate', 'type' => 'expense', 'color' => '#DB2777', 'icon' => 'heart', 'parent' => null],
        ['key' => 'expense_entertainment', 'name' => 'Divertisment', 'type' => 'expense', 'color' => '#0891B2', 'icon' => 'ticket', 'parent' => null],
        ['key' => 'expense_other', 'name' => 'Alte cheltuieli', 'type' => 'expense', 'color' => '#64748B', 'icon' => 'tag', 'parent' => null],
    ],
];
