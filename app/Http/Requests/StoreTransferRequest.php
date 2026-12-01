<?php

namespace App\Http\Requests;

use App\Models\Transfer;
use App\Rules\CurrencyAmountPrecision;
use App\Rules\PositiveDecimalAmount;
use App\Rules\ValidExchangeRate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Transfer::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $sourceCurrency = $this->ownedActiveAccountCurrency('source_account_id');

        return [
            'source_account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $this->user()->id)->where('is_active', true)],
            'destination_account_id' => ['required', 'integer', 'different:source_account_id', Rule::exists('accounts', 'id')->where('user_id', $this->user()->id)->where('is_active', true)],
            'source_amount' => ['required', 'string', 'max:20', new PositiveDecimalAmount, new CurrencyAmountPrecision($sourceCurrency)],
            'exchange_rate' => ['required', 'string', 'max:21', new ValidExchangeRate],
            'transfer_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:16000'],
        ];
    }

    private function ownedActiveAccountCurrency(string $field): string
    {
        $accountId = $this->input($field);

        if (! is_string($accountId) && ! is_int($accountId)) {
            return '';
        }

        return $this->user()?->accounts()
            ->where('is_active', true)
            ->whereKey($accountId)
            ->value('currency') ?? '';
    }
}
