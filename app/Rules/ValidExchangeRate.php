<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidExchangeRate implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(\d+)(?:\.(\d{1,10}))?$/D', $value, $matches)) {
            $fail('Cursul trebuie să fie un număr zecimal pozitiv, cu maximum 10 zecimale.');

            return;
        }

        $integerDigits = strlen(ltrim($matches[1], '0'));
        $allDigits = $matches[1].($matches[2] ?? '');

        if ($integerDigits > 10 || ! preg_match('/[1-9]/', $allDigits)) {
            $fail('Cursul trebuie să fie pozitiv și să se încadreze în DECIMAL(20,10).');
        }
    }
}
