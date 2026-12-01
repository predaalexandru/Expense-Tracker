<?php

namespace App\Http\Requests;

use App\Models\Budget;
use App\Rules\CurrencyAmountPrecision;
use App\Rules\PositiveDecimalAmount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $budget = $this->user()?->budgets()->find($this->route('budget'));

        if ($budget === null) {
            abort(404);
        }

        return $this->user()->can('update', $budget);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $currency = is_string($this->input('currency')) ? $this->input('currency') : '';

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $this->user()?->id)->where('category_type', 'expense')],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('currencies.supported', [])))],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'amount_limit' => ['required', 'string', 'max:20', new PositiveDecimalAmount, new CurrencyAmountPrecision($currency)],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $data = $validator->getData();
            $start = $data['period_start'] ?? null;
            $end = $data['period_end'] ?? null;

            if ($validator->errors()->has('period_start') || $validator->errors()->has('period_end') || ! is_string($start) || ! is_string($end)) {
                return;
            }

            $firstDay = substr($start, 0, 8).'01';
            $lastDay = date('Y-m-t', strtotime($start));

            if ($start !== $firstDay || $end !== $lastDay) {
                $validator->errors()->add('period_end', 'Bugetul trebuie să acopere luna calendaristică completă, de la prima până la ultima zi.');
            }

            if (! $validator->errors()->has('category_id') && ! $validator->errors()->has('currency') && ! $validator->errors()->has('period_start')) {
                $exists = Budget::query()
                    ->where('user_id', $this->user()?->id)
                    ->where('category_id', $data['category_id'] ?? null)
                    ->where('period_start', $start)
                    ->where('currency', $data['currency'] ?? null)
                    ->where('id', '<>', $this->user()?->budgets()->find($this->route('budget'))?->id)
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('period_start', 'Există deja un buget pentru această categorie, monedă și lună.');
                }
            }
        }];
    }
}
