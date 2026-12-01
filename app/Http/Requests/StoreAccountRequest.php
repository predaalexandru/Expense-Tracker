<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use App\Models\Account;
use App\Rules\CurrencyAmountPrecision;
use App\Support\CurrencyRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Account::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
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
                new CurrencyAmountPrecision(
                    is_string($this->input('currency')) ? $this->input('currency') : '',
                ),
            ],
        ];
    }
}
