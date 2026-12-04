<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use App\Rules\CurrencyAmountPrecision;
use App\Support\CurrencyRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->user()?->accounts()->find($this->route('account'));

        if ($account === null) {
            abort(404);
        }

        return $this->user()->can('update', $account);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $currency = is_string($this->input('currency')) ? $this->input('currency') : '';

        return [
            'name' => ['required', 'string', 'max:120'],
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'currency' => [
                'required',
                'string',
                'size:3',
                Rule::in(array_keys(CurrencyRegistry::supportedCurrencies())),
            ],
            'opening_balance' => [
                'required',
                'string',
                'max:20',
                new CurrencyAmountPrecision($currency),
            ],
        ];
    }
}
