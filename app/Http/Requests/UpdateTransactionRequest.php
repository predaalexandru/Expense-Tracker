<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Rules\CurrencyAmountPrecision;
use App\Rules\PositiveDecimalAmount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $transaction = $this->user()?->transactions()->find($this->route('transaction'));

        if ($transaction === null) {
            abort(404);
        }

        return $this->user()->can('update', $transaction);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $account = $this->user()?->accounts()->find($this->input('account_id'));

        return [
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $this->user()->id)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $this->user()->id)->where('category_type', $this->input('transaction_type'))],
            'transaction_type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required', 'string', 'max:20', new PositiveDecimalAmount, new CurrencyAmountPrecision($account?->currency ?? '')],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:16000'],
        ];
    }
}
