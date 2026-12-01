<?php

namespace App\Http\Requests;

use App\Rules\CurrencyAmountPrecision;
use App\Rules\PositiveDecimalAmount;
use App\Rules\ValidExchangeRate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $transfer = $this->user()?->transfers()->find($this->route('transfer'));

        if ($transfer === null) {
            abort(404);
        }

        return $this->user()->can('update', $transfer);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $sourceCurrency = $this->ownedAccountCurrency('source_account_id');

        return [
            'source_account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $this->user()->id)],
            'destination_account_id' => ['required', 'integer', 'different:source_account_id', Rule::exists('accounts', 'id')->where('user_id', $this->user()->id)],
            'source_amount' => ['required', 'string', 'max:20', new PositiveDecimalAmount, new CurrencyAmountPrecision($sourceCurrency)],
            'exchange_rate' => ['required', 'string', 'max:21', new ValidExchangeRate],
            'transfer_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:16000'],
        ];
    }

    private function ownedAccountCurrency(string $field): string
    {
        $accountId = $this->input($field);

        if (! is_string($accountId) && ! is_int($accountId)) {
            return '';
        }

        return $this->user()?->accounts()->whereKey($accountId)->value('currency') ?? '';
    }
}
