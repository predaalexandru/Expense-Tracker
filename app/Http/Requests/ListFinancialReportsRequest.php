<?php

namespace App\Http\Requests;

use App\Enums\CategoryType;
use App\Models\User;
use App\Support\CurrencyRegistry;
use App\Support\FinancialPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class ListFinancialReportsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'start_date' => ['nullable', 'required_with:end_date', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $userId)],
            'transaction_type' => ['nullable', Rule::in(['income', 'expense'])],
            'currency' => ['nullable', Rule::in(array_keys(CurrencyRegistry::supportedCurrencies()))],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            $startDate = $this->input('start_date');
            $endDate = $this->input('end_date');

            if ($startDate !== null && $endDate !== null) {
                try {
                    FinancialPeriod::fromDates($user, $startDate, $endDate);
                } catch (InvalidArgumentException) {
                    $validator->errors()->add('start_date', 'Perioada selectată conține o dată calendaristică invalidă.');

                    return;
                }
            }

            $accountId = $this->input('account_id');
            $currency = $this->input('currency');

            if ($accountId !== null && $currency !== null) {
                $accountCurrency = $user->accounts()->whereKey($accountId)->value('currency');

                if ($accountCurrency !== $currency) {
                    $validator->errors()->add('currency', 'Moneda selectată trebuie să coincidă cu moneda contului filtrat.');
                }
            }

            $categoryId = $this->input('category_id');
            $transactionType = $this->input('transaction_type');

            if ($categoryId !== null && $transactionType !== null) {
                $categoryType = $user->categories()->whereKey($categoryId)->value('category_type');
                $categoryType = $categoryType instanceof CategoryType ? $categoryType->value : $categoryType;

                if ($categoryType !== $transactionType) {
                    $validator->errors()->add('category_id', 'Tipul categoriei trebuie să corespundă tipului tranzacției selectat.');
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'start_date.required_with' => 'Completează ambele date ale perioadei.',
            'end_date.required_with' => 'Completează ambele date ale perioadei.',
            'start_date.date_format' => 'Data de început trebuie să fie în formatul AAAA-LL-ZZ.',
            'end_date.date_format' => 'Data de sfârșit trebuie să fie în formatul AAAA-LL-ZZ.',
            'end_date.after_or_equal' => 'Data de sfârșit nu poate preceda data de început.',
            'account_id.exists' => 'Contul selectat nu este disponibil.',
            'category_id.exists' => 'Categoria selectată nu este disponibilă.',
            'transaction_type.in' => 'Tipul tranzacției trebuie să fie venit sau cheltuială.',
            'currency.in' => 'Moneda selectată nu este acceptată.',
        ];
    }
}
