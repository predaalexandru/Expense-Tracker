<?php

namespace App\Rules;

use App\Support\CurrencyRegistry;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class CurrencyAmountPrecision implements ValidationRule
{
    public function __construct(private string $currency) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! CurrencyRegistry::acceptsAmountPrecision($this->currency, $value)) {
            $fail('Suma trebuie să fie un număr zecimal valid, cu precizia permisă pentru moneda selectată.');
        }
    }
}
