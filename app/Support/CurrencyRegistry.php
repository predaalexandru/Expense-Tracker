<?php

namespace App\Support;

final class CurrencyRegistry
{
    /**
     * @return array<string, int>
     */
    public static function supportedCurrencies(): array
    {
        return config('currencies.supported', []);
    }

    public static function precisionFor(string $currency): ?int
    {
        return self::supportedCurrencies()[$currency] ?? null;
    }

    public static function acceptsAmountPrecision(string $currency, mixed $amount): bool
    {
        $precision = self::precisionFor($currency);

        if ($precision === null || ! is_string($amount)) {
            return false;
        }

        if (! preg_match('/^-?\d+(?:\.(\d+))?$/D', $amount, $matches)) {
            return false;
        }

        $integerDigits = strlen(ltrim(explode('.', ltrim($amount, '-'), 2)[0], '0'));
        $fractionalDigits = strlen($matches[1] ?? '');

        return $integerDigits <= 15 && $fractionalDigits <= $precision;
    }
}
